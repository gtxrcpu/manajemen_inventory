@if($canReviewTransferRequests)
<section id="permintaan-stok-outlet" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Permintaan stok outlet">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><span class="material-symbols-outlined">inventory</span></span>
            <div><p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500">SPV Gudang</p><h2 class="mt-0.5 text-sm font-semibold text-slate-900">Permintaan stok outlet</h2><p class="mt-1 text-[11px] text-slate-500">Permintaan PIC ditinjau langsung oleh SPV Gudang tanpa menunggu Management.</p></div>
        </div>
        <span class="rounded-full {{ $pendingTransferRequests->where('status', 'pending')->isNotEmpty() ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600' }} px-3 py-1.5 text-xs font-semibold">{{ $pendingTransferRequests->where('status', 'pending')->count() }} perlu ditinjau</span>
    </div>

    @forelse($pendingTransferRequests as $outletRequest)
        @php
            $stockCheck = $outletRequest->items->map(function ($item) use ($requestAvailability) {
                $requested = (float) $item->quantity;
                $available = (float) ($requestAvailability[$item->product_id] ?? 0);
                return ['item' => $item, 'requested' => $requested, 'available' => $available, 'shortage' => max(0, $requested - $available)];
            });
            $isFullyAvailable = $stockCheck->every(fn ($line) => $line['shortage'] < 0.0005);
            $activePurchaseRequests = $outletRequest->purchaseRequests->filter(function ($pr) {
                if ($pr->status === 'pending_approval') return true;
                if ($pr->status !== 'approved') return false;
                if ($pr->purchaseOrder->isEmpty()) return true;
                return $pr->purchaseOrder->contains(fn ($po) => ! in_array($po->status, ['completed', 'received', 'closed_with_variance', 'cancelled'], true));
            });
        @endphp
        <article class="border-b border-slate-100 px-4 py-4 last:border-b-0 sm:px-5 sm:py-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2"><h3 class="font-mono text-sm font-semibold text-slate-900">{{ $outletRequest->reference }}</h3><span class="rounded-full px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide {{ $outletRequest->priority === 'urgent' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">{{ $outletRequest->priority === 'urgent' ? 'Urgent' : 'Normal' }}</span><span class="rounded-full px-2 py-0.5 text-[9px] font-semibold {{ $outletRequest->status === 'waiting_purchase' ? 'bg-violet-100 text-violet-800' : 'bg-amber-100 text-amber-800' }}">{{ $outletRequest->status === 'waiting_purchase' ? 'Menunggu pembelian' : 'Perlu cek stok' }}</span></div>
                    <p class="mt-1 text-xs text-slate-500">{{ $outletRequest->location?->name ?? 'Outlet' }} · Diminta {{ $outletRequest->requester?->name ?? 'PIC Outlet' }} · {{ $outletRequest->requested_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                </div>
                <span class="text-[10px] text-slate-500">{{ $outletRequest->items->count() }} produk</span>
            </div>

            <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200">
                <table class="w-full min-w-[520px] text-left text-xs">
                    <thead class="bg-slate-50 text-[9px] font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-2">Barang</th><th class="px-3 py-2 text-right">Diminta</th><th class="px-3 py-2 text-right">Bisa dikirim</th><th class="px-3 py-2 text-right">Kekurangan</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stockCheck as $line)
                            <tr><td class="px-3 py-2.5 font-medium text-slate-800">{{ $line['item']->product?->name ?? 'Produk tidak tersedia' }}<span class="ml-1.5 font-mono text-[9px] text-slate-400">{{ $line['item']->product?->sku }}</span></td><td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-slate-700">{{ \App\Support\QuantityFormatter::format($line['requested']) }} {{ $line['item']->product?->unit?->symbol }}</td><td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums font-semibold {{ $line['available'] + 0.0005 >= $line['requested'] ? 'text-emerald-700' : 'text-amber-800' }}">{{ \App\Support\QuantityFormatter::format($line['available']) }} {{ $line['item']->product?->unit?->symbol }}</td><td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums font-semibold {{ $line['shortage'] > 0.0005 ? 'text-rose-700' : 'text-slate-400' }}">{{ \App\Support\QuantityFormatter::format($line['shortage']) }} {{ $line['item']->product?->unit?->symbol }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($outletRequest->notes)<p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-[11px] leading-relaxed text-slate-600"><strong class="text-slate-700">Catatan outlet:</strong> {{ $outletRequest->notes }}</p>@endif
            @if($outletRequest->market_request_path)
                <a href="{{ route('inventory.transfers.requests.market-request', $outletRequest) }}" class="mt-2 inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] font-semibold text-blue-800 transition hover:bg-blue-100"><span class="material-symbols-outlined text-[16px]">description</span>Lihat lampiran market request <span class="font-normal text-blue-700">{{ $outletRequest->market_request_name }}</span></a>
            @endif

            @if($outletRequest->purchaseRequests->isNotEmpty())
                <div class="mt-3 rounded-lg border border-violet-100 bg-violet-50/70 px-3 py-2.5">
                    <p class="text-[10px] font-semibold text-violet-900">Riwayat pengadaan untuk permintaan ini</p>
                    <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1">
                        @foreach($outletRequest->purchaseRequests->sortByDesc('created_at') as $pr)
                            <a href="{{ route('purchasing.requests.show', $pr) }}" class="inline-flex items-center gap-1 text-[10px] font-semibold text-violet-800 underline decoration-violet-300 underline-offset-2 hover:text-violet-950">{{ $pr->reference }} · {{ $pr->status === 'pending_approval' ? 'Menunggu Management' : ($pr->status === 'approved' ? 'Disetujui' : 'Ditolak') }}<span class="material-symbols-outlined text-[13px]">open_in_new</span></a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-3 rounded-lg {{ $isFullyAvailable ? 'border border-emerald-200 bg-emerald-50/70' : 'border border-amber-200 bg-amber-50/70' }} p-3">
                @if($isFullyAvailable)
                    <div class="mb-3 flex items-start gap-2 text-[11px] leading-relaxed text-emerald-900"><span class="material-symbols-outlined text-[16px]">check_circle</span><p><strong>Stok mencukupi.</strong> Setujui permintaan untuk membuat transfer dan mengurangi stok gudang. Outlet menerima barang setelah mengonfirmasi penerimaan.</p></div>
                    <form method="POST" action="{{ route('inventory.transfers.requests.fulfill', $outletRequest) }}" class="flex flex-col items-stretch gap-2 sm:flex-row sm:items-end sm:justify-end">
                        @csrf
                        <label class="block text-[10px] font-semibold text-slate-700">Estimasi tiba di outlet <span class="text-rose-600">*</span><input type="datetime-local" name="expected_arrival_at" min="{{ now('Asia/Jakarta')->format('Y-m-d\\TH:i') }}" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 sm:w-56"></label>
                        <button class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-700 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-800"><span class="material-symbols-outlined text-[16px]">local_shipping</span>Setujui &amp; kirim</button>
                    </form>
                @else
                    <div class="flex items-start gap-2 text-[11px] leading-relaxed text-amber-950"><span class="material-symbols-outlined text-[16px]">inventory</span><p><strong>Stok belum mencukupi.</strong> SPV Gudang meneruskan permintaan ini ke Purchasing. Purchasing memeriksa estimasi harga dan membuat PR; Management menyetujui PR sebelum PO diterbitkan.</p></div>
                    @if($activePurchaseRequests->isNotEmpty())
                        <p class="mt-2 rounded-md bg-white/70 px-2.5 py-2 text-[10px] font-medium text-violet-900">Pengadaan masih berjalan. Setelah PO diterima di gudang, cek ulang stok di halaman ini untuk melanjutkan transfer.</p>
                    @elseif($outletRequest->status === 'waiting_purchase')
                        <p class="mt-2 rounded-md bg-white/70 px-2.5 py-2 text-[10px] font-medium text-violet-900">Permintaan sudah diteruskan. Purchasing akan melengkapi estimasi harga dan membuat PR untuk Management.</p>
                    @else
                        <form method="POST" action="{{ route('inventory.transfers.requests.purchase-shortage', $outletRequest) }}" class="mt-3 flex justify-end" data-confirm-title="Teruskan ke Purchasing?" data-confirm-message="Purchasing akan memeriksa estimasi harga dan membuat PR untuk persetujuan Management. Stok gudang tetap tidak berubah." data-confirm-button="Teruskan permintaan">
                            @csrf
                            <button class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#DC143C] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#b01030]"><span class="material-symbols-outlined text-[16px]">forward_to_inbox</span>Kirim ke Purchasing</button>
                        </form>
                    @endif
                @endif
            </div>
        </article>
    @empty
        <div class="px-5 py-10 text-center"><span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><span class="material-symbols-outlined">task_alt</span></span><p class="mt-3 text-sm font-semibold text-slate-800">Tidak ada permintaan outlet yang menunggu</p><p class="mt-1 text-xs text-slate-500">Permintaan baru akan muncul setelah PIC Outlet mengirimkannya.</p></div>
    @endforelse
</section>
@endif
