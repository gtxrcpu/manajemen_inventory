@if(auth()->user()->hasPermissionTo('purchasing.manage'))
<section class="space-y-3 rounded-2xl border border-amber-200 bg-amber-50/40 p-4 sm:p-5" aria-label="Permintaan stok outlet yang perlu dibuatkan PR">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-amber-800">Diteruskan SPV Gudang</p>
            <h2 class="mt-1 text-sm font-semibold text-slate-900">Permintaan stok outlet · perlu PR</h2>
            <p class="mt-1 text-xs text-slate-600">Periksa kekurangan, lengkapi harga, lalu kirim PR ke Management.</p>
        </div>
        <span class="rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-900">{{ $outletPurchaseRequests->total() }} menunggu</span>
    </div>

    @forelse($outletPurchaseRequests as $transferRequest)
        <article class="rounded-xl border border-amber-200/80 bg-white p-3.5 sm:p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-mono text-sm font-semibold text-slate-900">{{ $transferRequest->reference }}</p>
                    <p class="mt-1 text-xs text-slate-500">Outlet {{ $transferRequest->location?->name ?? 'tidak tersedia' }} · Gudang {{ $transferRequest->reviewer?->location?->name ?? 'tidak tersedia' }}</p>
                    <p class="mt-1 text-xs text-slate-500">Diminta {{ $transferRequest->requester?->name ?? 'PIC Outlet' }} · Diperiksa {{ $transferRequest->reviewer?->name ?? 'SPV Gudang' }}</p>
                </div>
                <a href="{{ route('purchasing.requests.from-outlet.create', $transferRequest) }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#DC143C] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#b01030]"><span class="material-symbols-outlined text-[16px]">request_quote</span>Buat PR</a>
            </div>
            @if($transferRequest->purchase_shortages?->isNotEmpty())
                <div class="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                    @foreach($transferRequest->purchase_shortages as $shortage)
                        <span class="rounded-lg bg-amber-50 px-2.5 py-1.5 text-[11px] text-amber-950"><strong>{{ $shortage['product']?->name ?? 'Produk' }}</strong> · kurang {{ \App\Support\QuantityFormatter::format($shortage['quantity']) }} {{ $shortage['product']?->unit?->symbol }}</span>
                    @endforeach
                </div>
            @else
                <p class="mt-3 border-t border-slate-100 pt-3 text-[11px] text-slate-500">Stok berubah sejak pemeriksaan SPV. Form PR akan menghitung ulang jumlah kekurangan sebelum disimpan.</p>
            @endif
            @if($transferRequest->market_request_path)
                <a href="{{ route('inventory.transfers.requests.market-request', $transferRequest) }}" class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-semibold text-blue-700 underline underline-offset-2"><span class="material-symbols-outlined text-[15px]">attach_file</span>Lihat lampiran permintaan outlet</a>
            @endif
        </article>
    @empty
        <div class="rounded-xl border border-dashed border-amber-300 bg-white/70 p-4 text-center text-xs text-slate-600">Belum ada permintaan kekurangan stok yang menunggu dibuatkan PR.</div>
    @endforelse

    @if($outletPurchaseRequests->hasPages())
        <div class="pt-1">{{ $outletPurchaseRequests->links() }}</div>
    @endif
</section>
@endif
