<?php

namespace App\Services;

use Carbon\CarbonInterface;
use App\Models\Location;
use App\Models\StockTransfer;
use App\Models\StockTransferRequest;
use App\Models\StockTransferReceipt;
use App\Models\User;
use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Services\PurchasingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockTransferService
{
    public function __construct(
        private readonly StockOutService $stockOutService,
        private readonly StockInService $stockInService,
        private readonly BatchInventoryService $batchInventoryService,
        private readonly PurchasingService $purchasingService,
        private readonly AdminAuditLogger $auditLogger,
        private readonly TransferApprovalAlertService $approvalAlerts,
    ) {}

    private function assertWarehouseSupervisor(int $userId, Location $warehouse): void
    {
        $user = User::find($userId);
        abort_unless($user && $user->hasPermissionTo('transfer.approve')
            && ($user->hasRole('super_admin') || ($user->hasRole('spvgudang')
                && $warehouse->type === Location::TYPE_WAREHOUSE
                && in_array((int) $warehouse->id, $user->assignedWarehouseLocationIds(), true))), 403);
    }

    /** Current dispatchable balance after expired, quarantined, and reserved stock is excluded. */
    public function availableStockAtWarehouse(int $warehouseId): array
    {
        $options = $this->batchInventoryService->stockOutOptions($warehouseId);
        $available = [];
        foreach ($options as $productId => $locations) {
            $available[$productId] = (float) collect($locations[$warehouseId] ?? [])
                ->reject(fn (array $batch) => $batch['expired'] ?? false)
                ->sum('quantity');
        }

        $reserved = StockTransfer::with('items')->where('source_location_id', $warehouseId)
            ->where('status', 'pending_approval')->get()
            ->flatMap(fn (StockTransfer $transfer) => $transfer->items->map(fn ($item) => [
                'product_id' => (int) $item->product_id, 'quantity' => (float) $item->quantity,
            ]))
            ->groupBy('product_id')->map(fn ($items) => (float) $items->sum('quantity'));

        foreach ($reserved as $productId => $quantity) {
            $available[$productId] = max(0, (float) ($available[$productId] ?? 0) - $quantity);
        }

        return $available;
    }

    public function requestStockCheck(StockTransferRequest $request, int $warehouseId): array
    {
        $available = $this->availableStockAtWarehouse($warehouseId);
        return $request->items->mapWithKeys(function ($item) use ($available) {
            $quantity = round((float) $item->quantity, 3);
            $stock = round((float) ($available[$item->product_id] ?? 0), 3);
            return [$item->product_id => [
                'requested' => $quantity,
                'available' => $stock,
                'shortage' => round(max(0, $quantity - $stock), 3),
            ]];
        })->all();
    }

    /** Forward an outlet stock shortage to Purchasing; Purchasing creates the priced PR. */
    public function requestPurchaseForShortage(StockTransferRequest $transferRequest, int $warehouseId): StockTransferRequest
    {
        return DB::transaction(function () use ($transferRequest, $warehouseId) {
            $warehouse = Location::whereKey($warehouseId)->where('type', Location::TYPE_WAREHOUSE)
                ->where('is_active', true)->lockForUpdate()->firstOrFail();
            $this->assertWarehouseSupervisor((int) auth()->id(), $warehouse);
            $request = StockTransferRequest::with(['items.product.unit', 'purchaseRequests.purchaseOrder'])
                ->lockForUpdate()->findOrFail($transferRequest->id);
            if ($request->status !== 'pending') {
                throw ValidationException::withMessages(['request' => 'Permintaan ini tidak sedang menunggu pemeriksaan stok.']);
            }
            if ($request->stock_transfer_id) {
                throw ValidationException::withMessages(['request' => 'Permintaan ini sudah memiliki transfer.']);
            }

            $availability = $this->requestStockCheck($request, (int) $warehouse->id);
            $shortages = $request->items->map(function ($item) use ($availability) {
                $line = $availability[$item->product_id];
                return ['item' => $item, ...$line];
            })->filter(fn (array $line) => $line['shortage'] > 0.0005)->values();
            if ($shortages->isEmpty()) {
                throw ValidationException::withMessages(['request' => 'Stok gudang sudah mencukupi seluruh permintaan. Gunakan tindakan Setujui & Kirim.']);
            }

            $hasOpenPurchase = $request->purchaseRequests->contains(function (PurchaseRequest $purchaseRequest) {
                if ($purchaseRequest->status === 'pending_approval') return true;
                if ($purchaseRequest->status !== 'approved') return false;
                if ($purchaseRequest->purchaseOrder->isEmpty()) return true;
                return $purchaseRequest->purchaseOrder->contains(fn ($order) => ! in_array($order->status, ['completed', 'received', 'closed_with_variance', 'cancelled'], true));
            });
            if ($hasOpenPurchase) {
                throw ValidationException::withMessages(['request' => 'Pengajuan pembelian terkait masih diproses. Tunggu persetujuan Management dan penerimaan PO sebelum membuat PR tambahan.']);
            }

            $request->update([
                'status' => 'waiting_purchase',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_note' => 'Stok gudang tidak mencukupi. Permintaan diteruskan ke Purchasing untuk pemeriksaan harga dan pembuatan PR.',
            ]);
            $this->auditLogger->record('stock_transfer.shortage_sent_to_purchasing', $request, [
                'reference' => $request->reference,
                'warehouse_id' => $warehouse->id,
                'shortages' => $shortages->map(fn (array $line) => [
                    'product_id' => $line['item']->product_id,
                    'quantity' => $line['shortage'],
                    'available' => $line['available'],
                ])->all(),
            ]);

            return $request->fresh(['reviewer', 'location', 'items.product.unit']);
        });
    }

    /** Purchasing submits a priced PR for the exact shortage approved for procurement. */
    public function createPurchaseRequestFromShortage(StockTransferRequest $transferRequest, int $warehouseId, array $data): PurchaseRequest
    {
        return DB::transaction(function () use ($transferRequest, $warehouseId, $data) {
            $request = StockTransferRequest::with('items')->lockForUpdate()->findOrFail($transferRequest->id);
            $warehouse = Location::whereKey($warehouseId)->where('type', Location::TYPE_WAREHOUSE)
                ->where('is_active', true)->lockForUpdate()->firstOrFail();
            if ($request->status !== 'waiting_purchase' || $request->stock_transfer_id) {
                throw ValidationException::withMessages(['request' => 'Permintaan outlet belum diteruskan ke Purchasing atau sudah diproses.']);
            }
            if ((int) $data['location_id'] !== (int) $warehouse->id) {
                throw ValidationException::withMessages(['location_id' => 'Lokasi PR harus sesuai gudang yang memeriksa permintaan outlet.']);
            }

            $availability = $this->requestStockCheck($request, (int) $warehouse->id);
            $shortages = collect($availability)->filter(fn (array $line) => $line['shortage'] > 0.0005);
            if ($shortages->isEmpty()) {
                throw ValidationException::withMessages(['request' => 'Stok gudang sekarang sudah mencukupi. Minta SPV Gudang memeriksa ulang permintaan ini.']);
            }
            $submittedItems = collect($data['items'])->keyBy(fn (array $item) => (int) $item['product_id']);
            if ($submittedItems->count() !== $shortages->count()) {
                throw ValidationException::withMessages(['items' => 'Daftar barang PR harus sama dengan barang yang kekurangan stok.']);
            }
            foreach ($shortages as $productId => $line) {
                $submitted = $submittedItems->get((int) $productId);
                if (! $submitted || abs((float) $submitted['quantity'] - (float) $line['shortage']) > 0.0005) {
                    throw ValidationException::withMessages(['items' => 'Jumlah kekurangan berubah atau tidak sesuai. Muat ulang formulir Purchasing untuk memperbarui jumlah.']);
                }
            }

            $hasOpenPurchase = $request->purchaseRequests()->whereIn('status', ['pending_approval', 'approved'])->exists();
            if ($hasOpenPurchase) {
                throw ValidationException::withMessages(['request' => 'Permintaan ini sudah memiliki PR yang masih diproses.']);
            }

            $data['stock_transfer_request_id'] = $request->id;
            $purchaseRequest = $this->purchasingService->createRequest($data);
            $request->update(['review_note' => 'Purchasing membuat '.$purchaseRequest->reference.' untuk ditinjau Management.']);
            $this->auditLogger->record('stock_transfer.shortage_pr_created_by_purchasing', $request, [
                'reference' => $request->reference,
                'purchase_request_id' => $purchaseRequest->id,
                'purchase_request_reference' => $purchaseRequest->reference,
                'warehouse_id' => $warehouse->id,
                'estimated_total' => $purchaseRequest->estimated_total,
            ]);

            return $purchaseRequest;
        });
    }

    /** Supervisor approves a fully available outlet request and dispatches it through the regular FEFO stock ledger. */
    public function fulfillOutletRequest(StockTransferRequest $transferRequest, int $warehouseId, CarbonInterface $expectedArrivalAt): StockTransfer
    {
        $warehouse = Location::whereKey($warehouseId)->where('type', Location::TYPE_WAREHOUSE)
            ->where('is_active', true)->firstOrFail();
        $this->assertWarehouseSupervisor((int) auth()->id(), $warehouse);
        $request = StockTransferRequest::with('items')->findOrFail($transferRequest->id);
        if (! in_array($request->status, ['pending', 'waiting_purchase'], true) || $request->stock_transfer_id) {
            throw ValidationException::withMessages(['request' => 'Permintaan ini sudah diproses atau tidak lagi menunggu pemeriksaan.']);
        }
        $availability = $this->requestStockCheck($request, $warehouseId);
        if (collect($availability)->contains(fn (array $line) => $line['shortage'] > 0.0005)) {
            throw ValidationException::withMessages(['request' => 'Stok tersedia sudah berubah dan belum mencukupi. Ajukan kekurangan ke Purchasing.']);
        }

        $previousStatus = $request->status;
        $request->update(['status' => 'picking', 'picked_by' => auth()->id(), 'picked_at' => now()]);
        try {
            $transfer = $this->dispatch([
                'source_location_id' => $warehouseId,
                'destination_location_id' => $request->location_id,
                'request_id' => $request->id,
                'prepared_by' => auth()->id(),
                'notes' => 'Pemenuhan permintaan outlet '.$request->reference.($request->notes ? ' · '.$request->notes : ''),
                'items' => $request->items->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->quantity])->all(),
            ], queueApprovalAlert: false);
            $transfer = $this->approveDispatch($transfer, $expectedArrivalAt, allowDirectOutletRequestApproval: true);
            $request->update([
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_note' => 'Stok tersedia dan permintaan disetujui. Transfer '.$transfer->reference.' sedang dalam perjalanan.',
            ]);
            $this->auditLogger->record('stock_transfer.outlet_request_fulfilled', $request, [
                'reference' => $request->reference, 'transfer_id' => $transfer->id,
                'transfer_reference' => $transfer->reference, 'warehouse_id' => $warehouseId,
            ]);
            return $transfer;
        } catch (\Throwable $exception) {
            $request->refresh();
            if (! $request->stock_transfer_id && $request->status === 'picking') {
                $request->update(['status' => $previousStatus, 'picked_by' => null, 'picked_at' => null]);
            }
            throw $exception;
        }
    }

    /** Automatically dispatch a previously approved outlet request once its linked PO receipt makes the full quantity available. */
    public function autoFulfillAfterPurchaseReceipt(\App\Models\StockIn $receipt): ?StockTransfer
    {
        if ($receipt->status !== 'approved' || ! $receipt->purchase_order_id) return null;

        $receipt->loadMissing('purchaseOrder.request.stockTransferRequest');
        $purchaseRequest = $receipt->purchaseOrder?->request;
        $request = $purchaseRequest?->stockTransferRequest;
        if (! $request || $request->status !== 'waiting_purchase' || $request->stock_transfer_id || ! $request->reviewed_by) return null;
        if ((int) $purchaseRequest->location_id !== (int) $receipt->location_id) return null;

        $request->load('items');
        $availability = $this->requestStockCheck($request, (int) $receipt->location_id);
        if (collect($availability)->contains(fn (array $line) => $line['shortage'] > 0.0005)) return null;

        $request->update(['status' => 'picking', 'picked_by' => $receipt->received_by, 'picked_at' => now()]);
        try {
            $transfer = $this->dispatch([
                'source_location_id' => (int) $receipt->location_id,
                'destination_location_id' => (int) $request->location_id,
                'request_id' => $request->id,
                'prepared_by' => $receipt->received_by,
                'notes' => 'Otomatis dikirim setelah penerimaan '.$receipt->reference.' untuk permintaan outlet '.$request->reference.'.',
                'items' => $request->items->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->quantity])->all(),
            ], queueApprovalAlert: false);

            $transfer = $this->approveDispatch(
                $transfer,
                now()->addHour(),
                allowDirectOutletRequestApproval: true,
                approvedById: (int) $request->reviewed_by,
            );
            $request->update([
                'review_note' => 'Kekurangan telah diterima melalui '.$receipt->reference.'. Transfer '.$transfer->reference.' otomatis dikirim ke outlet.',
            ]);
            $this->auditLogger->record('stock_transfer.outlet_request_auto_fulfilled', $request, [
                'reference' => $request->reference,
                'stock_in_id' => $receipt->id,
                'purchase_request_id' => $purchaseRequest->id,
                'transfer_id' => $transfer->id,
                'transfer_reference' => $transfer->reference,
                'approved_by' => $request->reviewed_by,
            ]);

            return $transfer;
        } catch (\Throwable $exception) {
            $request->refresh();
            if (! $request->stock_transfer_id && $request->status === 'picking') {
                $request->update(['status' => 'waiting_purchase', 'picked_by' => null, 'picked_at' => null]);
            }
            throw $exception;
        }
    }

    public function request(array $data): StockTransferRequest
    {
        return DB::transaction(function () use ($data) {
            $location = Location::whereKey($data['location_id'])->where('is_active', true)->lockForUpdate()->first();
            if (! $location || $location->type !== Location::TYPE_OUTLET) {
                throw ValidationException::withMessages(['location_id' => 'Pilih outlet aktif.']);
            }
            $request = StockTransferRequest::create([
                'reference' => 'REQ-OUT-'.$location->code.'-'.now()->format('ymdHis').'-'.random_int(10, 99),
                'location_id' => $location->id,
                'requested_by' => auth()->id(),
                'status' => 'pending',
                'priority' => $data['priority'] ?? 'normal',
                'requested_at' => now(),
                'notes' => $data['notes'] ?? null,
                'market_request_path' => $data['market_request_path'] ?? null,
                'market_request_name' => $data['market_request_name'] ?? null,
            ]);
            foreach ($data['items'] as $item) $request->items()->create($item);
            $this->auditLogger->record('stock_transfer.requested', $request, ['reference' => $request->reference, 'location_id' => $location->id, 'priority' => $request->priority]);
            return $request;
        });
    }

    public function dispatch(array $data, bool $queueApprovalAlert = true): StockTransfer
    {
        $transfer = DB::transaction(function () use ($data) {
            $locations = Location::whereIn('id', [$data['source_location_id'], $data['destination_location_id']])
                ->where('is_active', true)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $locations->get($data['source_location_id']);
            $destination = $locations->get($data['destination_location_id']);
            if (! $source || $source->type !== Location::TYPE_WAREHOUSE) throw ValidationException::withMessages(['source_location_id' => 'Lokasi asal harus berupa gudang aktif.']);
            if (! $destination || $destination->type !== Location::TYPE_OUTLET || $source->is($destination)) throw ValidationException::withMessages(['destination_location_id' => 'Lokasi tujuan harus berupa outlet aktif yang berbeda dari gudang asal.']);

            // Pending approvals reserve stock so concurrent prepared transfers cannot
            // collectively exceed the warehouse balance before dispatch.
            $reservedItems = StockTransfer::with('items')
                ->where('source_location_id', $source->id)
                ->where('status', 'pending_approval')
                ->get()
                ->flatMap(fn (StockTransfer $pending) => $pending->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                ]));

            // Reject impossible transfers before creating a pending_approval record.
            $this->stockOutService->assertAvailable([
                'location_id' => $source->id,
                'issued_at' => now()->toDateString(),
                'items' => $reservedItems->concat($data['items'])->all(),
            ]);

            $request = null;
            if (! empty($data['request_id'])) {
                $request = StockTransferRequest::with('items')->lockForUpdate()->findOrFail($data['request_id']);
                if ($request->status !== 'picking' || (int) $request->location_id !== (int) $destination->id) throw ValidationException::withMessages(['request_id' => 'Permintaan harus berstatus picking dan outletnya harus sesuai.']);
                $requested = $request->items->keyBy('product_id');
                foreach ($data['items'] as $line) {
                    if (! $requested->has((int) $line['product_id']) || (float) $line['quantity'] > (float) $requested[(int) $line['product_id']]->quantity) {
                        throw ValidationException::withMessages(['items' => 'Jumlah picking tidak boleh melebihi permintaan outlet.']);
                    }
                }
            }

            $transfer = StockTransfer::create([
                'reference' => $this->generateTransferReference(), 'source_location_id' => $source->id, 'destination_location_id' => $destination->id,
                'stock_transfer_request_id' => $request?->id, 'prepared_by' => $data['prepared_by'] ?? auth()->id(), 'status' => 'pending_approval',
                'dispatched_at' => null, 'notes' => $data['notes'] ?? null,
            ]);
            foreach ($data['items'] as $item) {
                $transfer->items()->create(['product_id' => $item['product_id'], 'quantity' => $item['quantity']]);
            }
            if ($request) $request->update(['status' => 'awaiting_approval', 'stock_transfer_id' => $transfer->id]);
            $this->auditLogger->record('stock_transfer.submitted_for_approval', $transfer, [
                'reference' => $transfer->reference, 'source_location_id' => $source->id, 'destination_location_id' => $destination->id,
                'request_id' => $request?->id, 'item_count' => $transfer->items()->count(),
            ]);
            return $transfer;
        });

        if ($queueApprovalAlert) $this->approvalAlerts->queue($transfer);

        return $transfer;
    }

    private function generateTransferReference(): string
    {
        do {
            $reference = 'TRF-'.now()->format('Ymd-His').'-'.Str::upper(Str::random(4));
        } while (StockTransfer::where('reference', $reference)->exists());

        return $reference;
    }

    public function approveDispatch(StockTransfer $transfer, CarbonInterface $expectedArrivalAt, bool $allowDirectOutletRequestApproval = false, ?int $approvedById = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $expectedArrivalAt, $allowDirectOutletRequestApproval, $approvedById) {
            $transfer = StockTransfer::with(['sourceLocation', 'destinationLocation', 'items', 'request'])
                ->lockForUpdate()->findOrFail($transfer->id);
            if ($transfer->status !== 'pending_approval') {
                throw ValidationException::withMessages(['transfer' => 'Transfer ini tidak lagi menunggu persetujuan.']);
            }
            $approverId = $allowDirectOutletRequestApproval ? (int) ($approvedById ?? auth()->id()) : (int) auth()->id();
            $this->assertWarehouseSupervisor($approverId, $transfer->sourceLocation);
            if (! $allowDirectOutletRequestApproval && (int) $transfer->prepared_by === $approverId && ! User::findOrFail($approverId)->hasRole('super_admin')) {
                throw ValidationException::withMessages(['transfer' => 'Pembuat transfer tidak dapat menyetujui transfernya sendiri.']);
            }

            $stockOut = $this->stockOutService->issue([
                'reference' => 'TRF-OUT-'.$transfer->id,
                'destination' => 'Transfer '.$transfer->reference.' ke '.$transfer->destinationLocation->name,
                'location_id' => $transfer->source_location_id,
                'issued_at' => now()->toDateString(),
                'notes' => $transfer->notes,
                'items' => $transfer->items->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->quantity])->all(),
            ]);

            $transfer->items()->delete();
            foreach ($stockOut->items()->orderBy('id')->get() as $item) {
                $transfer->items()->create([
                    'product_id' => $item->product_id,
                    'source_batch_id' => $item->batch_id,
                    'stock_out_item_id' => $item->id,
                    'quantity' => $item->quantity,
                ]);
            }

            $transfer->update([
                'stock_out_id' => $stockOut->id,
                'status' => 'in_transit',
                'dispatched_by' => auth()->id(),
                'dispatched_at' => now(),
                'expected_arrival_at' => $expectedArrivalAt,
                'approved_by' => $approverId,
                'approved_at' => now(),
            ]);
            $transfer->request?->update(['status' => 'dispatched']);
            $this->auditLogger->record('stock_transfer.approved_and_dispatched', $transfer, [
                'reference' => $transfer->reference,
                'source_location_id' => $transfer->source_location_id,
                'destination_location_id' => $transfer->destination_location_id,
                'stock_out_id' => $stockOut->id,
                'approved_by' => $approverId,
            ]);

            return $transfer;
        });
    }

    public function receive(StockTransfer $transfer, array $data): array
    {
        return DB::transaction(function () use ($transfer, $data) {
            $transfer = StockTransfer::with(['sourceLocation', 'destinationLocation', 'items.sourceBatch.stockIn'])
                ->lockForUpdate()->findOrFail($transfer->id);
            if (! in_array($transfer->status, ['in_transit', 'partially_received', 'discrepancy_open'], true)) throw ValidationException::withMessages(['transfer' => 'Transfer ini sudah ditutup atau tidak lagi menunggu penerimaan.']);
            if (! $transfer->destinationLocation->is_active || $transfer->destinationLocation->type !== Location::TYPE_OUTLET) throw ValidationException::withMessages(['transfer' => 'Lokasi outlet tujuan sudah tidak aktif.']);

            $receivedAt = now();
            $lines = [];
            $byTransferItem = [];
            foreach ($transfer->items as $item) {
                $quantity = (float) ($data['items'][$item->id] ?? 0);
                $remaining = (float) $item->quantity - (float) $item->received_quantity;
                if ($quantity < 0 || $quantity > $remaining + 0.0005) throw ValidationException::withMessages(['items.'.$item->id => 'Jumlah diterima melebihi sisa barang yang dikirim.']);
                if ($quantity > 0) {
                    $byTransferItem[$item->id] = $item;
                    $batchReceivedAt = $item->sourceBatch?->batch_received_at ?? $item->sourceBatch?->stockIn?->received_at;
                    $lines[] = ['product_id' => $item->product_id, 'quantity' => $quantity, 'batch_number' => $item->sourceBatch?->batch_number,
                        'expiry_date' => $item->sourceBatch?->expiry_date?->toDateString(), 'batch_received_at' => $batchReceivedAt?->toDateString()];
                }
            }
            $isFinal = (bool) ($data['is_final'] ?? false);
            $hasRemaining = collect($transfer->items)->contains(fn ($item) => ((float) $item->quantity - (float) $item->received_quantity - (float) ($data['items'][$item->id] ?? 0)) > 0.0005);
            if ($isFinal && $hasRemaining && blank($data['discrepancy_reason'] ?? null)) throw ValidationException::withMessages(['discrepancy_reason' => 'Jelaskan selisih sebelum menutup penerimaan.']);
            if (! $isFinal && count($lines) === 0) throw ValidationException::withMessages(['items' => 'Masukkan jumlah yang diterima atau tutup penerimaan dengan alasan selisih.']);

            $receiptStockIn = null;
            if ($lines) {
                $receiptStockIn = $this->stockInService->receive([
                    'reference' => 'TRF-IN-'.$transfer->id.'-'.($transfer->receipts()->count() + 1), 'supplier_id' => null,
                    'source' => 'Transfer '.$transfer->reference.' dari '.$transfer->sourceLocation->name, 'location_id' => $transfer->destination_location_id,
                    'received_at' => $receivedAt->toDateString(), 'notes' => $data['notes'] ?? null, 'items' => $lines,
                ], requiresOutletApproval: false);
            }
            $receipt = StockTransferReceipt::create(['stock_transfer_id' => $transfer->id, 'stock_in_id' => $receiptStockIn?->id,
                'received_by' => auth()->id(), 'received_at' => $receivedAt, 'is_final' => $isFinal || ! $hasRemaining, 'notes' => $data['notes'] ?? null]);
            $stockInItems = $receiptStockIn?->items()->orderBy('id')->get() ?? collect();
            $receiptIndex = 0;
            foreach ($byTransferItem as $index => $transferItem) {
                $stockInItem = $stockInItems->get($receiptIndex++);
                $receivedQuantity = (float) ($data['items'][$index] ?? 0);
                $transferItem->received_quantity = (float) $transferItem->received_quantity + $receivedQuantity;
                if ($transfer->status === 'discrepancy_open' && ! $isFinal) {
                    $transferItem->discrepancy_quantity = max(0, (float) $transferItem->discrepancy_quantity - $receivedQuantity);
                }
                $transferItem->save();
                $receipt->items()->create(['stock_transfer_item_id' => $transferItem->id, 'stock_in_item_id' => $stockInItem?->id,
                    'quantity' => $data['items'][$index]]);
                if (! $transferItem->stock_in_item_id && $stockInItem) $transferItem->update(['stock_in_item_id' => $stockInItem->id, 'destination_batch_id' => $stockInItem->id]);
            }
            foreach ($transfer->items as $item) {
                $remaining = (float) $item->quantity - (float) $item->received_quantity;
                if ($isFinal && $remaining > 0.0005) {
                    $item->update(['discrepancy_quantity' => $remaining, 'discrepancy_reason' => $data['discrepancy_reason']]);
                }
            }
            $allReceived = $transfer->items()->whereRaw('received_quantity < quantity')->doesntExist();
            $hasOpenDiscrepancy = $transfer->items()->where('discrepancy_quantity', '>', 0)->exists();
            $status = $allReceived ? 'received' : (($isFinal || $transfer->status === 'discrepancy_open' || $hasOpenDiscrepancy) ? 'discrepancy_open' : 'partially_received');
            $transfer->update(['stock_in_id' => $transfer->stock_in_id ?? $receiptStockIn?->id, 'status' => $status,
                'received_by' => auth()->id(), 'received_at' => $isFinal || $allReceived ? $receivedAt : $transfer->received_at]);
            $this->auditLogger->record('stock_transfer.received', $transfer, [
                'reference' => $transfer->reference, 'stock_in_id' => $receiptStockIn?->id, 'receipt_id' => $receipt->id,
                'received_by' => auth()->id(), 'status' => $status, 'is_final' => $isFinal,
            ]);
            return ['transfer' => $transfer, 'receipt' => $receipt];
        });
    }

    public function resolveDiscrepancy(StockTransfer $transfer, int $itemId, array $data): StockTransfer
    {
        if (! Schema::hasTable('stock_transfer_discrepancy_resolutions')) {
            throw ValidationException::withMessages(['transfer' => 'Penyelesaian discrepancy belum aktif. Migration fitur ini perlu dipasang terlebih dahulu.']);
        }

        return DB::transaction(function () use ($transfer, $itemId, $data) {
            $transfer = StockTransfer::lockForUpdate()->findOrFail($transfer->id);
            if ($transfer->status !== 'discrepancy_open') {
                throw ValidationException::withMessages(['transfer' => 'Transfer ini tidak memiliki discrepancy terbuka.']);
            }

            $item = $transfer->items()->lockForUpdate()->findOrFail($itemId);
            $quantity = (float) $data['quantity'];
            if ($quantity <= 0 || $quantity - (float) $item->discrepancy_quantity > 0.0005) {
                throw ValidationException::withMessages(['quantity' => 'Jumlah penyelesaian melebihi discrepancy yang masih terbuka.']);
            }

            $resolution = $item->discrepancyResolutions()->create([
                'resolution_type' => $data['resolution_type'],
                'quantity' => $quantity,
                'reason' => trim($data['reason']),
                'resolved_by' => auth()->id(),
                'resolved_at' => now(),
            ]);
            $item->update(['discrepancy_quantity' => max(0, (float) $item->discrepancy_quantity - $quantity)]);

            $hasOpenDiscrepancy = $transfer->items()->where('discrepancy_quantity', '>', 0)->exists();
            $allReceived = $transfer->items()->whereRaw('received_quantity < quantity')->doesntExist();
            $status = $allReceived ? 'received' : ($hasOpenDiscrepancy ? 'discrepancy_open' : 'received_with_discrepancy');
            $transfer->update(['status' => $status]);

            $this->auditLogger->record('stock_transfer.discrepancy_resolved', $transfer, [
                'reference' => $transfer->reference,
                'transfer_item_id' => $item->id,
                'resolution_id' => $resolution->id,
                'resolution_type' => $resolution->resolution_type,
                'quantity' => $quantity,
                'remaining_discrepancy' => (float) $item->fresh()->discrepancy_quantity,
                'status' => $status,
            ]);

            return $transfer->fresh();
        });
    }
}
