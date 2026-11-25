<?php

namespace App\Services;

use App\Models\Location;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryKpiReportService
{
    private const TARGETS = [
        'accuracy' => 98.0,
        'health' => 90.0,
        'fulfillment' => 95.0,
        'waste' => 2.0,
        'receipt_quality' => 98.0,
    ];

    public function build(array $filters, User $user): array
    {
        $locationIds = $this->allowedLocationIds($filters, $user);
        $locations = Location::query()->where('is_active', true)->whereIn('id', $locationIds)->orderBy('name')->get(['id', 'name', 'type']);
        $locationIds = $locations->pluck('id')->map(fn ($id) => (int) $id)->all();
        $from = Carbon::parse($filters['date_from'], 'Asia/Jakarta')->startOfDay();
        $to = Carbon::parse($filters['date_to'], 'Asia/Jakarta')->endOfDay();
        $period = ['from' => $from, 'to' => $to];

        $opnameByLocation = $this->opnameMetrics($locationIds, $period);
        $transferByLocation = $this->transferMetrics($locationIds, $period);
        $disposalByLocation = $this->disposalMetrics($locationIds, $period);
        $lossByLocation = $this->opnameLossMetrics($locationIds, $period);
        $stockOutByLocation = $this->stockOutMetrics($locationIds, $period);
        $receiptByLocation = $this->receiptMetrics($locationIds, $period);
        $healthByLocation = $this->healthMetrics($locationIds);

        $totalOpnameRows = (int) collect($opnameByLocation)->sum('total_rows');
        $accurateOpnameRows = (int) collect($opnameByLocation)->sum('accurate_rows');
        $opnameSessionCount = (int) collect($opnameByLocation)->sum('session_count');
        $netVariance = (float) collect($opnameByLocation)->sum('net_variance');
        $allHealthPairs = (int) collect($healthByLocation)->sum('pairs');
        $healthyPairs = (int) collect($healthByLocation)->sum('healthy');
        $criticalItems = (int) collect($healthByLocation)->sum('critical');
        $emptyItems = (int) collect($healthByLocation)->sum('empty_items');
        $transferRequested = (float) collect($transferByLocation)->sum('requested');
        $transferReceived = (float) collect($transferByLocation)->sum('received');
        $discrepancyCases = (int) collect($transferByLocation)->sum('discrepancy_cases');
        $processCount = (int) collect($transferByLocation)->sum('process_count');
        $processMinutesTotal = (float) collect($transferByLocation)->sum('process_minutes_total');
        $disposalExpired = (float) collect($disposalByLocation)->sum('expired');
        $disposalDamaged = (float) collect($disposalByLocation)->sum('damaged');
        $opnameLoss = (float) collect($lossByLocation)->sum('quantity');
        $stockOutQuantity = (float) collect($stockOutByLocation)->sum('quantity');
        $deliveredFromSuppliers = (float) collect($receiptByLocation)->sum('delivered');
        $acceptedFromSuppliers = (float) collect($receiptByLocation)->sum('accepted');
        $poVarianceCount = (int) collect($receiptByLocation)->sum('variance_receipts');

        $metrics = [
            'accuracy' => $this->metric($totalOpnameRows ? $accurateOpnameRows / $totalOpnameRows * 100 : null, 'high', self::TARGETS['accuracy'], [
                ['label' => 'Sesi opname selesai', 'value' => $opnameSessionCount],
                ['label' => 'Selisih bersih', 'value' => $netVariance],
                ['label' => 'Baris dihitung', 'value' => $totalOpnameRows],
            ]),
            'health' => $this->metric($allHealthPairs ? $healthyPairs / $allHealthPairs * 100 : null, 'high', self::TARGETS['health'], [
                ['label' => 'Item kritis', 'value' => $criticalItems],
                ['label' => 'Stok kosong', 'value' => $emptyItems],
                ['label' => 'Item-lokasi aktif', 'value' => $allHealthPairs],
            ]),
            'fulfillment' => $this->metric($transferRequested > 0 ? $transferReceived / $transferRequested * 100 : null, 'high', self::TARGETS['fulfillment'], [
                ['label' => 'Kasus selisih', 'value' => $discrepancyCases],
                ['label' => 'Rata-rata proses', 'value' => $processCount > 0 ? round($processMinutesTotal / $processCount / 60, 1).' jam' : 'N/A'],
                ['label' => 'Diterima / diminta', 'value' => $transferReceived.' / '.$transferRequested],
            ]),
            'waste' => $this->metric($stockOutQuantity > 0 ? ($disposalExpired + $disposalDamaged + $opnameLoss) / $stockOutQuantity * 100 : null, 'low', self::TARGETS['waste'], [
                ['label' => 'Expired', 'value' => $disposalExpired],
                ['label' => 'Rusak fisik', 'value' => $disposalDamaged],
                ['label' => 'Selisih minus opname', 'value' => $opnameLoss],
            ]),
            'receipt_quality' => $this->metric($deliveredFromSuppliers > 0 ? $acceptedFromSuppliers / $deliveredFromSuppliers * 100 : null, 'high', self::TARGETS['receipt_quality'], [
                ['label' => 'PO dengan selisih / ditolak', 'value' => $poVarianceCount],
                ['label' => 'Layak / datang', 'value' => $acceptedFromSuppliers.' / '.$deliveredFromSuppliers],
            ]),
        ];

        $rows = $locations->map(function (Location $location) use ($opnameByLocation, $transferByLocation, $disposalByLocation, $lossByLocation, $healthByLocation, $stockOutByLocation, $receiptByLocation) {
            $id = (int) $location->id;
            $opname = $opnameByLocation[$id] ?? [];
            $transfer = $transferByLocation[$id] ?? [];
            $health = $healthByLocation[$id] ?? [];
            $disposal = $disposalByLocation[$id] ?? [];
            $loss = $lossByLocation[$id] ?? [];
            $stockOut = $stockOutByLocation[$id] ?? [];
            $receipt = $receiptByLocation[$id] ?? [];
            $accuracy = ! empty($opname['total_rows']) ? $opname['accurate_rows'] / $opname['total_rows'] * 100 : null;
            $fulfillment = ! empty($transfer['requested']) ? $transfer['received'] / $transfer['requested'] * 100 : null;
            $shrinkage = (float) ($disposal['expired'] ?? 0) + (float) ($disposal['damaged'] ?? 0) + (float) ($loss['quantity'] ?? 0);
            $shrinkageRate = ! empty($stockOut['quantity']) ? $shrinkage / $stockOut['quantity'] * 100 : null;
            $receiptQuality = ! empty($receipt['delivered']) ? $receipt['accepted'] / $receipt['delivered'] * 100 : null;
            $status = $this->performanceStatus($accuracy, $health['pairs'] ? $health['healthy'] / $health['pairs'] * 100 : null, $fulfillment, $shrinkageRate, $receiptQuality);

            return [
                'location_id' => $id,
                'location' => $location->name,
                'type' => $location->type,
                'active_skus' => (int) ($health['skus'] ?? 0),
                'critical' => (int) ($health['critical'] ?? 0),
                'accuracy' => $accuracy,
                'fulfillment' => $fulfillment,
                'shrinkage' => $shrinkage,
                'shrinkage_rate' => $shrinkageRate,
                'receipt_quality' => $receiptQuality,
                'performance' => $status,
            ];
        })->values();

        $maxCritical = max(1, (int) ($rows->max('critical') ?? 0));
        $maxDisposal = max(0.001, (float) $rows->max('shrinkage'));
        $chart = $rows->map(fn (array $row) => [
            ...$row,
            'critical_bar' => $row['critical'] / $maxCritical * 100,
            'shrinkage_bar' => $row['shrinkage'] / $maxDisposal * 100,
        ]);

        $topProducts = $this->topProblemProducts($locationIds, $period);
        $exportRows = $this->exportRows($metrics, $rows, $topProducts);

        return [
            'metrics' => $metrics,
            'locations' => $locations,
            'locationRows' => $rows,
            'chartRows' => $chart,
            'topProducts' => $topProducts,
            'periodLabel' => $from->format('d M Y').' – '.$to->format('d M Y'),
            'exportRows' => $exportRows,
        ];
    }

    private function allowedLocationIds(array $filters, User $user): array
    {
        if ($user->isLocationScopedUser()) {
            $assigned = $user->assignedLocationIds();
            $selected = $filters['location_id'] ?? null;
            if ($selected && $selected !== 'all') return in_array((int) $selected, $assigned, true) ? [(int) $selected] : [];
            return $assigned;
        }
        $query = Location::query()->where('is_active', true);
        if (($filters['location_id'] ?? null) && $filters['location_id'] !== 'all') $query->whereKey($filters['location_id']);
        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function opnameMetrics(array $locationIds, array $period): array
    {
        if (! $locationIds) return [];
        return DB::table('stock_opnames as o')->join('stock_opname_items as i', 'i.stock_opname_id', '=', 'o.id')
            ->where('o.status', 'approved')->whereNotNull('o.reviewed_at')
            ->whereBetween('o.reviewed_at', [$period['from'], $period['to']])->whereIn('o.location_id', $locationIds)
            ->groupBy('o.location_id')->select('o.location_id')
            ->selectRaw('COUNT(i.id) as total_rows')
            ->selectRaw('SUM(CASE WHEN ABS(i.variance) < 0.0005 THEN 1 ELSE 0 END) as accurate_rows')
            ->selectRaw('COUNT(DISTINCT o.id) as session_count')
            ->selectRaw('SUM(i.variance) as net_variance')->get()->keyBy('location_id')->map(fn ($row) => (array) $row)->all();
    }

    private function healthMetrics(array $locationIds): array
    {
        if (! $locationIds) return [];
        $balances = DB::table('stock_movements')->select('product_id', 'location_id')
            ->selectRaw("SUM(CASE WHEN type = 'in' THEN quantity ELSE -quantity END) as quantity")
            ->groupBy('product_id', 'location_id');
        $rows = DB::table('products as p')->crossJoin('locations as l')
            ->leftJoin('product_location_stock_thresholds as th', fn ($join) => $join->on('th.product_id', '=', 'p.id')->on('th.location_id', '=', 'l.id'))
            ->leftJoinSub($balances, 'b', fn ($join) => $join->on('b.product_id', '=', 'p.id')->on('b.location_id', '=', 'l.id'))
            ->where('p.is_active', true)->whereNull('p.deleted_at')->where('l.is_active', true)->whereNull('l.deleted_at')
            ->whereIn('l.id', $locationIds)
            ->where(function ($activePair) {
                $activePair->whereExists(fn ($query) => $query->selectRaw('1')->from('stock_movements as active_movement')
                    ->whereColumn('active_movement.product_id', 'p.id')->whereColumn('active_movement.location_id', 'l.id'))
                    ->orWhereExists(fn ($query) => $query->selectRaw('1')->from('product_location_stock_thresholds as active_threshold')
                        ->whereColumn('active_threshold.product_id', 'p.id')->whereColumn('active_threshold.location_id', 'l.id'));
            })
            ->select('l.id as location_id')->selectRaw('COUNT(DISTINCT p.id) as skus')->selectRaw('COUNT(*) as pairs')
            ->selectRaw('SUM(CASE WHEN COALESCE(b.quantity, 0) > COALESCE(th.minimum_quantity, 0) THEN 1 ELSE 0 END) as healthy')
            ->selectRaw('SUM(CASE WHEN COALESCE(th.minimum_quantity, 0) > 0 AND COALESCE(b.quantity, 0) <= th.minimum_quantity THEN 1 ELSE 0 END) as critical')
            ->selectRaw('SUM(CASE WHEN COALESCE(b.quantity, 0) <= 0.0005 THEN 1 ELSE 0 END) as empty_items')
            ->groupBy('l.id')->get();
        return $rows->keyBy('location_id')->map(fn ($row) => (array) $row)->all();
    }

    private function transferMetrics(array $locationIds, array $period): array
    {
        if (! $locationIds) return [];
        $requestedItems = DB::table('stock_transfer_request_items')->select('stock_transfer_request_id')
            ->selectRaw('SUM(quantity) as requested')->groupBy('stock_transfer_request_id');
        $transfers = DB::table('stock_transfers as t')->join('stock_transfer_items as i', 'i.stock_transfer_id', '=', 't.id')
            ->leftJoin('stock_transfer_requests as r', 'r.id', '=', 't.stock_transfer_request_id')
            ->leftJoinSub($requestedItems, 'ri', fn ($join) => $join->on('ri.stock_transfer_request_id', '=', 'r.id'))
            ->whereIn('t.status', ['received', 'received_with_discrepancy'])
            ->whereNotNull('t.received_at')->whereBetween('t.received_at', [$period['from'], $period['to']])
            ->whereIn('t.destination_location_id', $locationIds)
            ->groupBy('t.id', 't.destination_location_id', 't.status', 't.received_at', 't.dispatched_at', 'r.requested_at', 'ri.requested')
            ->select('t.id', 't.destination_location_id as location_id', 't.status', 't.received_at', 't.dispatched_at', 'r.requested_at')
            ->selectRaw('COALESCE(ri.requested, SUM(i.quantity)) as requested')->selectRaw('SUM(i.received_quantity) as received')
            ->selectRaw('SUM(i.discrepancy_quantity) as discrepancy_quantity')->get();

        $metrics = [];
        foreach ($transfers as $transfer) {
            $id = (int) $transfer->location_id;
            $metrics[$id] ??= ['requested' => 0.0, 'received' => 0.0, 'discrepancy_cases' => 0, 'process_minutes_total' => 0.0, 'process_count' => 0];
            $metrics[$id]['requested'] += (float) $transfer->requested;
            $metrics[$id]['received'] += (float) $transfer->received;
            if ($transfer->status === 'received_with_discrepancy' || (float) $transfer->discrepancy_quantity > 0) $metrics[$id]['discrepancy_cases']++;
            $start = $transfer->requested_at ?: $transfer->dispatched_at;
            if ($start && $transfer->received_at) {
                $metrics[$id]['process_minutes_total'] += Carbon::parse($start)->diffInMinutes(Carbon::parse($transfer->received_at));
                $metrics[$id]['process_count']++;
            }
        }
        return $metrics;
    }

    private function disposalMetrics(array $locationIds, array $period): array
    {
        if (! $locationIds) return [];
        $rows = DB::table('stock_disposals as d')->join('stock_disposal_items as i', 'i.stock_disposal_id', '=', 'd.id')
            ->join('stock_movements as m', 'm.stock_disposal_item_id', '=', 'i.id')->where('m.type', 'out')
            ->where('d.status', 'approved')->whereNotNull('d.reviewed_at')->whereBetween('d.reviewed_at', [$period['from'], $period['to']])
            ->whereIn('d.location_id', $locationIds)->whereIn('d.reason_category', ['expired', 'damaged'])
            ->groupBy('d.location_id', 'd.reason_category')->select('d.location_id', 'd.reason_category')
            ->selectRaw('SUM(m.quantity) as quantity')->selectRaw('COUNT(DISTINCT d.id) as cases')->get();
        $metrics = [];
        foreach ($rows as $row) {
            $id = (int) $row->location_id;
            $metrics[$id] ??= ['expired' => 0.0, 'damaged' => 0.0, 'cases' => 0];
            $key = $row->reason_category === 'expired' ? 'expired' : 'damaged';
            $metrics[$id][$key] += (float) $row->quantity;
            $metrics[$id]['cases'] += (int) $row->cases;
        }
        return $metrics;
    }

    private function opnameLossMetrics(array $locationIds, array $period): array
    {
        if (! $locationIds) return [];
        return DB::table('stock_opnames as o')->join('stock_opname_items as i', 'i.stock_opname_id', '=', 'o.id')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('stock_movements as m')->whereColumn('m.stock_opname_item_id', 'i.id'))
            ->where('o.status', 'approved')->whereNotNull('o.reviewed_at')
            ->whereBetween('o.reviewed_at', [$period['from'], $period['to']])->whereIn('o.location_id', $locationIds)
            ->where('i.variance', '<', 0)->groupBy('o.location_id')->select('o.location_id')
            ->selectRaw('SUM(ABS(i.variance)) as quantity')->get()->keyBy('location_id')->map(fn ($row) => (array) $row)->all();
    }

    private function stockOutMetrics(array $locationIds, array $period): array
    {
        if (! $locationIds) return [];
        return DB::table('stock_outs as o')->join('stock_out_items as i', 'i.stock_out_id', '=', 'o.id')
            ->join('stock_movements as m', 'm.stock_out_item_id', '=', 'i.id')->where('m.type', 'out')
            ->whereBetween('o.issued_at', [$period['from']->toDateString(), $period['to']->toDateString()])->whereIn('o.location_id', $locationIds)
            ->groupBy('o.location_id')->select('o.location_id')->selectRaw('SUM(m.quantity) as quantity')
            ->get()->keyBy('location_id')->map(fn ($row) => (array) $row)->all();
    }

    private function receiptMetrics(array $locationIds, array $period): array
    {
        if (! $locationIds) return [];
        $posted = DB::table('stock_movements')->select('stock_in_item_id')->selectRaw('SUM(quantity) as accepted')
            ->whereNotNull('stock_in_item_id')->where('type', 'in')->groupBy('stock_in_item_id');
        return DB::table('stock_ins as s')->join('stock_in_items as i', 'i.stock_in_id', '=', 's.id')
            ->leftJoinSub($posted, 'm', fn ($join) => $join->on('m.stock_in_item_id', '=', 'i.id'))
            ->whereNotNull('s.purchase_order_id')->where('s.status', 'approved')->whereNotNull('s.decided_at')
            ->whereBetween('s.received_at', [$period['from'], $period['to']])->whereIn('s.location_id', $locationIds)
            ->groupBy('s.location_id')->select('s.location_id')
            ->selectRaw('SUM(COALESCE(i.delivered_quantity, i.quantity)) as delivered')
            ->selectRaw('SUM(COALESCE(m.accepted, 0)) as accepted')
            ->selectRaw('COUNT(DISTINCT CASE WHEN ABS(COALESCE(i.delivered_quantity, i.quantity) - COALESCE(m.accepted, 0)) > 0.0005 THEN s.id END) as variance_receipts')
            ->get()->keyBy('location_id')->map(fn ($row) => (array) $row)->all();
    }

    private function topProblemProducts(array $locationIds, array $period): Collection
    {
        if (! $locationIds) return collect();
        $variance = DB::table('stock_opnames as o')->join('stock_opname_items as i', 'i.stock_opname_id', '=', 'o.id')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('stock_movements as m')->whereColumn('m.stock_opname_item_id', 'i.id'))
            ->where('o.status', 'approved')->whereNotNull('o.reviewed_at')->whereBetween('o.reviewed_at', [$period['from'], $period['to']])
            ->whereIn('o.location_id', $locationIds)->whereRaw('ABS(i.variance) >= 0.0005')->groupBy('i.product_id')->select('i.product_id')
            ->selectRaw('COUNT(DISTINCT i.id) as variance_rows')->selectRaw('SUM(ABS(i.variance)) as variance_quantity')->get()->keyBy('product_id');
        $disposal = DB::table('stock_disposals as d')->join('stock_disposal_items as i', 'i.stock_disposal_id', '=', 'd.id')
            ->join('stock_movements as m', 'm.stock_disposal_item_id', '=', 'i.id')->where('m.type', 'out')
            ->where('d.status', 'approved')->whereNotNull('d.reviewed_at')->whereBetween('d.reviewed_at', [$period['from'], $period['to']])
            ->whereIn('d.location_id', $locationIds)->whereIn('d.reason_category', ['expired', 'damaged'])->groupBy('i.product_id')
            ->select('i.product_id')->selectRaw('SUM(m.quantity) as disposal_quantity')->selectRaw('COUNT(DISTINCT d.id) as disposal_cases')->get()->keyBy('product_id');
        $balances = DB::table('stock_movements')->select('product_id', 'location_id')
            ->selectRaw("SUM(CASE WHEN type = 'in' THEN quantity ELSE -quantity END) as quantity")
            ->groupBy('product_id', 'location_id');
        $critical = DB::table('products as p')->crossJoin('locations as l')
            ->leftJoin('product_location_stock_thresholds as th', fn ($join) => $join->on('th.product_id', '=', 'p.id')->on('th.location_id', '=', 'l.id'))
            ->leftJoinSub($balances, 'b', fn ($join) => $join->on('b.product_id', '=', 'p.id')->on('b.location_id', '=', 'l.id'))
            ->where('p.is_active', true)->whereNull('p.deleted_at')->where('l.is_active', true)->whereNull('l.deleted_at')->whereIn('l.id', $locationIds)
            ->where(function ($activePair) {
                $activePair->whereExists(fn ($query) => $query->selectRaw('1')->from('stock_movements as active_movement')
                    ->whereColumn('active_movement.product_id', 'p.id')->whereColumn('active_movement.location_id', 'l.id'))
                    ->orWhereExists(fn ($query) => $query->selectRaw('1')->from('product_location_stock_thresholds as active_threshold')
                        ->whereColumn('active_threshold.product_id', 'p.id')->whereColumn('active_threshold.location_id', 'l.id'));
            })
            ->where('th.minimum_quantity', '>', 0)->whereRaw('COALESCE(b.quantity, 0) <= th.minimum_quantity')
            ->select('p.id')->selectRaw('COUNT(DISTINCT l.id) as critical_locations')->groupBy('p.id')->get()->keyBy('id');
        $ids = collect($variance->keys())->merge($disposal->keys())->merge($critical->keys())->unique()->values();
        if ($ids->isEmpty()) return collect();

        return DB::table('products as p')->join('units as u', 'u.id', '=', 'p.unit_id')->whereIn('p.id', $ids)->where('p.is_active', true)->whereNull('p.deleted_at')
            ->get(['p.id', 'p.sku', 'p.name', 'u.symbol as unit'])->map(function ($product) use ($variance, $disposal, $critical) {
                $var = $variance->get($product->id);
                $waste = $disposal->get($product->id);
                $product->variance_rows = (int) ($var->variance_rows ?? 0);
                $product->variance_quantity = (float) ($var->variance_quantity ?? 0);
                $product->critical_locations = (int) ($critical->get($product->id)->critical_locations ?? 0);
                $product->disposal_quantity = (float) ($waste->disposal_quantity ?? 0);
                $product->disposal_cases = (int) ($waste->disposal_cases ?? 0);
                $product->issue_score = $product->variance_rows + $product->critical_locations + $product->disposal_cases;
                return $product;
            })->sortByDesc('issue_score')->take(10)->values();
    }

    private function metric(?float $value, string $direction, float $target, array $details): array
    {
        $meetsTarget = $value !== null && ($direction === 'high' ? $value >= $target : $value <= $target);
        return ['value' => $value, 'direction' => $direction, 'target' => $target, 'meets_target' => $meetsTarget, 'details' => $details];
    }

    private function performanceStatus(?float $accuracy, ?float $health, ?float $fulfillment, ?float $waste, ?float $receipt): string
    {
        $values = [$accuracy, $health, $fulfillment, $waste, $receipt];
        if (! collect($values)->contains(fn ($value) => $value !== null)) return 'Belum ada data';
        $misses = 0;
        if ($accuracy !== null && $accuracy < self::TARGETS['accuracy']) $misses++;
        if ($health !== null && $health < self::TARGETS['health']) $misses++;
        if ($fulfillment !== null && $fulfillment < self::TARGETS['fulfillment']) $misses++;
        if ($waste !== null && $waste > self::TARGETS['waste']) $misses++;
        if ($receipt !== null && $receipt < self::TARGETS['receipt_quality']) $misses++;
        return $misses === 0 ? 'Sesuai target' : ($misses > 1 ? 'Perlu perhatian' : 'Pantau');
    }

    private function exportRows(array $metrics, Collection $locations, Collection $topProducts): array
    {
        $rows = [];
        $labels = [
            'accuracy' => 'Akurasi Stok', 'health' => 'Kesehatan Stok', 'fulfillment' => 'Pemenuhan Transfer',
            'waste' => 'Penyusutan & Limbah', 'receipt_quality' => 'Ketepatan Penerimaan Supplier',
        ];
        foreach ($metrics as $key => $metric) {
            $details = collect($metric['details'])->map(fn ($detail) => $detail['label'].': '.$detail['value'])->implode(' | ');
            $status = $metric['value'] === null ? 'Belum ada data' : ($metric['meets_target'] ? 'Memenuhi target' : 'Di bawah target');
            $rows[] = ['KPI', $labels[$key], $metric['value'] === null ? 'N/A' : round($metric['value'], 2).'%', $details, $status];
        }
        foreach ($locations as $location) $rows[] = ['Lokasi', $location['location'], $location['active_skus'].' SKU aktif', 'Kritis: '.$location['critical'].' | Akurasi: '.($location['accuracy'] === null ? 'N/A' : round($location['accuracy'], 2).'%').' | Transfer: '.($location['fulfillment'] === null ? 'N/A' : round($location['fulfillment'], 2).'%').' | Disposal/selisih: '.$location['shrinkage'], $location['performance']];
        foreach ($topProducts as $product) $rows[] = ['Top SKU', $product->sku.' · '.$product->name, 'Skor '.$product->issue_score, 'Selisih: '.$product->variance_quantity.' '.$product->unit.' | Lokasi kritis: '.$product->critical_locations.' | Disposal: '.$product->disposal_quantity.' '.$product->unit, 'Perlu ditinjau'];
        return $rows;
    }
}
