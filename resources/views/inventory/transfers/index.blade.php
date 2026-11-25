@extends('layouts.dashboard')
@php $pageTitle = 'Distribusi Stok'; @endphp

@section('mobile-content')
<main class="w-full space-y-4 p-4">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="font-poppins text-xl font-semibold">Distribusi Stok</h1>
            <p class="mt-0.5 text-xs text-secondary">Permintaan outlet & pengiriman stok antar lokasi.</p>
        </div>
        @if($isPic)
            <a href="{{ route('inventory.transfers.requests.create') }}" class="rounded-xl bg-primary px-3 py-2 text-xs font-semibold text-white">+ Minta stok</a>
        @elseif($canManage)
            <a href="{{ route('inventory.transfers.create') }}" class="rounded-xl bg-primary px-3 py-2 text-xs font-semibold text-white">+ Kirim stok</a>
        @endif
    </div>

    @if(auth()->user()->hasPermissionTo('stock.manage'))
        <a href="{{ route('inventory.stock-in.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-outline bg-white px-4 py-3 text-sm font-semibold text-on-surface shadow-sm transition hover:border-primary/40 hover:bg-surface-container-low">
            <span class="flex items-center gap-2"><span class="material-symbols-outlined text-[19px] text-emerald-700">move_to_inbox</span>Riwayat barang masuk</span>
            <span class="flex items-center gap-1 text-xs font-medium text-secondary">Lihat Stock In<span class="material-symbols-outlined text-[17px]">arrow_forward</span></span>
        </a>
    @endif

    @if(session('status'))
        <p class="rounded-xl bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</p>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 gap-3">
        <div class="flex items-center justify-between gap-3 rounded-xl border border-outline bg-white p-4 shadow-sm">
            <div class="min-w-0"><p class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Total Transfer</p>
            <p class="mt-1.5 font-poppins text-xl font-semibold text-on-surface">{{ $stats['total'] }}</p></div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-container-low"><span class="material-symbols-outlined block text-[20px] leading-none text-secondary">swap_horiz</span></span>
        </div>
        <div class="flex items-center justify-between gap-3 rounded-xl border border-outline bg-white p-4 shadow-sm">
            <div class="min-w-0"><p class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Dalam Perjalanan</p>
            <p class="mt-1.5 font-poppins text-xl font-semibold text-on-surface">{{ $stats['in_transit'] }}</p><p class="mt-1 text-xs text-secondary">{{ \App\Support\QuantityFormatter::format($stats['in_transit_quantity'] ?? 0) }} unit masih dalam kendali perusahaan</p></div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50"><span class="material-symbols-outlined block text-[20px] leading-none text-amber-700">local_shipping</span></span>
        </div>
        <div class="flex items-center justify-between gap-3 rounded-xl border border-outline bg-white p-4 shadow-sm">
            <div class="min-w-0"><p class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Diterima</p>
            <p class="mt-1.5 font-poppins text-xl font-semibold text-on-surface">{{ $stats['received'] }}</p></div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-50"><span class="material-symbols-outlined block text-[20px] leading-none text-green-700">task_alt</span></span>
        </div>
        @if($isWarehouseSupervisor)
        <a href="{{ route('inventory.transfers.index', ['status' => 'pending_approval']) }}" class="flex items-center justify-between gap-3 rounded-xl border border-violet-200 bg-violet-50 p-4 shadow-sm">
            <div class="min-w-0"><p class="text-[10px] font-semibold uppercase tracking-wider text-violet-800">Menunggu Persetujuan</p><p class="mt-1.5 font-poppins text-xl font-semibold text-violet-950">{{ $stats['pending_approval'] }}</p></div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white"><span class="material-symbols-outlined block text-[20px] leading-none text-violet-700">fact_check</span></span>
        </a>
        @endif
        <div class="flex items-center justify-between gap-3 rounded-xl border border-outline bg-white p-4 shadow-sm">
            <div class="min-w-0"><p class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Permintaan Aktif</p>
            <p class="mt-1.5 font-poppins text-xl font-semibold text-on-surface">{{ $stats['pending_requests'] }}</p></div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10"><span class="material-symbols-outlined block text-[20px] leading-none text-primary">pending_actions</span></span>
        </div>
        <div class="flex items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 p-4 shadow-sm">
            <div class="min-w-0"><p class="text-[10px] font-semibold uppercase tracking-wider text-red-800">Discrepancy Terbuka</p>
            <p class="mt-1.5 font-poppins text-xl font-semibold text-red-900">{{ $stats['open_discrepancies'] }}</p></div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white"><span class="material-symbols-outlined block text-[20px] leading-none text-red-700">report_problem</span></span>
        </div>
    </div>

    @if($isWarehouseSupervisor && ($stats['pending_approval'] ?? 0) > 0)
        <a href="{{ route('approvals.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-violet-200 bg-violet-50 p-4 text-violet-950 transition hover:bg-violet-100">
            <span class="flex items-center gap-3"><span class="material-symbols-outlined text-violet-700">fact_check</span><span><strong class="block text-sm">{{ $stats['pending_approval'] }} transfer menunggu persetujuan</strong><span class="text-xs text-violet-800">Periksa tujuan dan jumlah sebelum stok gudang dikeluarkan.</span></span></span>
            <span class="shrink-0 text-xs font-semibold text-violet-800">Buka approval &rarr;</span>
        </a>
    @endif

    {{-- Permintaan Outlet --}}
    @if($isPic)
    <section class="space-y-3">
        <div><h2 class="font-semibold text-sm text-gray-800">Permintaan Stok Saya</h2><p class="mt-1 text-xs text-gray-500">Pantau pemeriksaan SPV Gudang dan proses pemenuhan barang.</p></div>
        @forelse($requests as $transferRequest)
        <article class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-semibold text-sm text-gray-800">{{ $transferRequest->reference }}</p>
                    <p class="mt-0.5 text-xs text-gray-500">{{ $transferRequest->location->name }} · {{ $transferRequest->requester?->name ?? 'PIC Outlet' }}</p>
                </div>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $transferRequest->priority === 'urgent' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">
                    {{ $transferRequest->priority === 'urgent' ? 'URGENT' : 'NORMAL' }}
                </span>
                <span class="shrink-0 rounded-full bg-amber-200 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                    {{ $transferRequest->status === 'waiting_purchase' ? 'Menunggu pengadaan' : ($transferRequest->transfer?->status === 'received' ? 'Sudah diterima' : ($transferRequest->status === 'dispatched' ? 'Dalam perjalanan' : 'Menunggu pemeriksaan gudang')) }}
                </span>
            </div>
            <ul class="mt-2 space-y-0.5 text-xs text-gray-600">
                @foreach($transferRequest->items as $item)
                <li class="flex items-center gap-1"><span class="material-symbols-outlined shrink-0 text-[14px] leading-none text-gray-400">inventory_2</span>{{ $item->product->name }} — {{ \App\Support\QuantityFormatter::format($item->quantity) }} {{ $item->product->unit->symbol }}</li>
                @endforeach
            </ul>
            @if($transferRequest->market_request_path)
                <a href="{{ route('inventory.transfers.requests.market-request', $transferRequest) }}" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-[10px] font-semibold text-blue-800"><span class="material-symbols-outlined text-[15px]">description</span>Lihat lampiran market request</a>
            @endif
            @if($transferRequest->status === 'waiting_purchase' && $transferRequest->purchaseRequests->isNotEmpty())
                @php
                    $latestPurchaseRequest = $transferRequest->purchaseRequests->sortByDesc('created_at')->first();
                @endphp
                <p class="mt-3 rounded-lg bg-violet-50 px-3 py-2 text-[10px] leading-relaxed text-violet-900">{{ $latestPurchaseRequest->status === 'pending_approval' ? 'Kekurangan stok menunggu persetujuan Management.' : ($latestPurchaseRequest->status === 'approved' ? 'PR disetujui; gudang menunggu barang dari PO.' : 'Pengajuan pembelian perlu ditinjau kembali.') }}</p>
            @endif
            @if($transferRequest->transfer)<a href="{{ route('inventory.transfers.show', $transferRequest->transfer) }}" class="mt-3 block rounded-lg border border-gray-200 px-3 py-2 text-center text-xs font-semibold text-gray-700">Lihat dokumen transfer &rarr;</a>@endif
        </article>
        @empty
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-6 text-center"><p class="text-sm font-semibold text-gray-700">Belum ada permintaan stok</p><p class="mt-1 text-xs text-gray-500">Permintaan yang Anda kirim ke gudang akan muncul di sini.</p></div>
        @endforelse
        {{ $requests->links() }}
    </section>
    @endif

    {{-- Transfer List --}}
    <section class="space-y-3">
        <h2 class="font-semibold text-sm text-gray-700">Riwayat Transfer</h2>
        @forelse($transfers as $transfer)
        @php
            $statusMap = ['pending_approval' => ['label' => 'Menunggu SPV Gudang', 'class' => 'bg-violet-100 text-violet-800'], 'in_transit' => ['label' => 'Dalam perjalanan', 'class' => 'bg-amber-100 text-amber-800'],
                'partially_received'   => ['label' => 'Diterima sebagian', 'class' => 'bg-blue-100 text-blue-800'],
                'received'             => ['label' => 'Diterima', 'class' => 'bg-green-100 text-green-800'],
                'discrepancy_open' => ['label' => 'Discrepancy terbuka', 'class' => 'bg-red-100 text-red-800'],
                'received_with_discrepancy' => ['label' => 'Selesai (selisih diputuskan)', 'class' => 'bg-purple-100 text-purple-800']];
            $st = $statusMap[$transfer->status] ?? ['label' => $transfer->status, 'class' => 'bg-gray-100 text-gray-700'];
            if ($transfer->status === 'in_transit' && $transfer->expected_arrival_at?->isPast()) $st = ['label' => 'Terlambat', 'class' => 'bg-rose-100 text-rose-800'];
        @endphp
        <a href="{{ route('inventory.transfers.show', $transfer) }}" class="block rounded-2xl border border-outline bg-white p-4 hover:border-primary/40 transition-colors">
            <div class="flex items-start justify-between gap-2">
                <p class="font-semibold text-sm text-gray-800">{{ $transfer->reference }}</p>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $st['class'] }}">{{ $st['label'] }}</span>
            </div>
            <div class="mt-2 flex items-center gap-1 text-xs text-gray-600">
                <span class="material-symbols-outlined shrink-0 text-[14px] leading-none">warehouse</span>
                {{ $transfer->sourceLocation->name }}
                <span class="material-symbols-outlined shrink-0 text-[14px] leading-none text-gray-400">arrow_forward</span>
                {{ $transfer->destinationLocation->name }}
            </div>
            <p class="mt-1 text-xs text-gray-400">{{ $transfer->dispatched_at ? $transfer->dispatched_at->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB' : 'Menunggu persetujuan' }} · {{ $transfer->items->count() }} barang</p>
            @if($transfer->expected_arrival_at)<p class="mt-1 text-[10px] {{ $transfer->status === 'in_transit' && $transfer->expected_arrival_at->isPast() ? 'font-semibold text-rose-700' : 'text-slate-500' }}">Estimasi tiba {{ $transfer->expected_arrival_at->timezone('Asia/Jakarta')->format('d M, H:i') }} WIB</p>@endif
        </a>
        @if($isPic && $canReceive && in_array($transfer->status, ['in_transit', 'partially_received', 'discrepancy_open'], true))
            <a href="{{ route('inventory.transfers.show', $transfer) }}#receipt-form" class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                <span class="material-symbols-outlined text-[18px]">fact_check</span> Konfirmasi penerimaan barang
            </a>
        @endif
        @empty
        <div class="rounded-2xl border border-outline bg-white p-8 text-center text-sm text-secondary">Belum ada transfer stok.</div>
        @endforelse
        {{ $transfers->links() }}
    </section>
</main>
@endsection

@section('desktop-content')
<section class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-poppins text-2xl font-semibold">Distribusi Stok</h1>
            <p class="mt-1 text-sm text-gray-500">Permintaan outlet, picking gudang, pengiriman, dan penerimaan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
        @if(auth()->user()->hasPermissionTo('stock.manage'))
            <a href="{{ route('inventory.stock-in.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:border-emerald-300 hover:bg-emerald-50">
                <span class="material-symbols-outlined text-[18px] text-emerald-700">move_to_inbox</span>Riwayat Stock In
            </a>
        @endif
        @if($isPic)
            <a href="{{ route('inventory.transfers.requests.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#DC143C] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#b01030] transition-colors">
                <span class="material-symbols-outlined text-[18px]">add</span> Minta Stok
            </a>
        @elseif($canManage)
            <a href="{{ route('inventory.transfers.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#DC143C] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#b01030] transition-colors">
                <span class="material-symbols-outlined text-[18px]">local_shipping</span> Kirim Stok
            </a>
        @endif
        </div>
    </div>

    @if(session('status'))
        <div class="flex items-center gap-3 rounded-xl bg-green-50 border border-green-200 p-4 text-sm text-green-800">
            <span class="material-symbols-outlined text-[20px] text-green-600">check_circle</span>
            {{ session('status') }}
        </div>
    @endif

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-xl border border-outline bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Total Transfer</p>
                    <p class="mt-1.5 font-poppins text-xl font-semibold text-on-surface">{{ $stats['total'] }}</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-surface-container-low">
                    <span class="material-symbols-outlined text-[20px] text-secondary">swap_horiz</span>
                </div>
            </div>
        </div>
        <div class="rounded-xl border border-outline bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Dalam Perjalanan</p>
                    <p class="mt-1.5 font-poppins text-xl font-semibold text-on-surface">{{ $stats['in_transit'] }}</p>
                    <p class="mt-1 text-xs text-secondary">{{ \App\Support\QuantityFormatter::format($stats['in_transit_quantity'] ?? 0) }} unit persediaan perusahaan</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50">
                    <span class="material-symbols-outlined text-[20px] text-amber-700">local_shipping</span>
                </div>
            </div>
        </div>
        <div class="rounded-xl border border-outline bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Diterima</p>
                    <p class="mt-1.5 font-poppins text-xl font-semibold text-on-surface">{{ $stats['received'] }}</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-50">
                    <span class="material-symbols-outlined text-[20px] text-green-700">task_alt</span>
                </div>
            </div>
        </div>
        <div class="rounded-xl border border-outline bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Permintaan Aktif</p>
                    <p class="mt-1.5 font-poppins text-xl font-semibold text-on-surface">{{ $stats['pending_requests'] }}</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10">
                    <span class="material-symbols-outlined text-[20px] text-primary">pending_actions</span>
                </div>
            </div>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-red-800">Discrepancy Terbuka</p>
                    <p class="mt-1.5 font-poppins text-xl font-semibold text-red-900">{{ $stats['open_discrepancies'] }}</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white">
                    <span class="material-symbols-outlined text-[20px] text-red-700">report_problem</span>
                </div>
            </div>
        </div>
    </div>

    @if($isWarehouseSupervisor && ($stats['pending_approval'] ?? 0) > 0)
        <a href="{{ route('approvals.index') }}" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-violet-200 bg-violet-50 px-5 py-4 text-violet-950 transition hover:border-violet-300 hover:bg-violet-100">
            <span class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-violet-700"><span class="material-symbols-outlined">fact_check</span></span><span><strong class="block text-sm">{{ $stats['pending_approval'] }} transfer menunggu persetujuan</strong><span class="mt-0.5 block text-xs text-violet-800">Periksa tujuan dan jumlah sebelum stok gudang dikeluarkan.</span></span></span>
            <span class="rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-violet-800">Buka approval &rarr;</span>
        </a>
    @endif

    {{-- Filter Toolbar --}}
    <form method="GET" action="{{ route('inventory.transfers.index') }}" data-auto-filter class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
        <div class="flex-1 min-w-[200px]">
            <label class="mb-1.5 block text-xs font-medium text-gray-600">Cari referensi</label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 material-symbols-outlined text-[18px] text-gray-400">search</span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nomor referensi…" class="w-full rounded-xl border border-gray-200 pl-9 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
            </div>
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-medium text-gray-600">Status</label>
            <select name="status" class="rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua status</option>
                <option value="in_transit" @selected(request('status') === 'in_transit')>Dalam perjalanan</option>
                <option value="pending_approval" @selected(request('status') === 'pending_approval')>Menunggu SPV Gudang</option>
                <option value="partially_received" @selected(request('status') === 'partially_received')>Diterima sebagian</option>
                <option value="discrepancy_open" @selected(request('status') === 'discrepancy_open')>Discrepancy terbuka</option>
                <option value="received" @selected(request('status') === 'received')>Diterima</option>
                <option value="received_with_discrepancy" @selected(request('status') === 'received_with_discrepancy')>Selesai (selisih diputuskan)</option>
            </select>
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-medium text-gray-600">Dari tanggal</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-medium text-gray-600">Sampai tanggal</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
        </div>
        <div class="flex gap-2">
            <a href="{{ route('inventory.transfers.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 px-4 py-2 text-sm text-gray-600 hover:bg-gray-50 transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </a>
        </div>
    </form>

    {{-- Permintaan Outlet --}}
    @if($isPic)
    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-gray-100 bg-gradient-to-r from-amber-50 to-orange-50 px-6 py-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-amber-600">pending_actions</span>
                <div><h2 class="font-semibold text-gray-800">Permintaan Stok Saya</h2><p class="mt-0.5 text-xs font-normal text-gray-500">Pantau pemeriksaan SPV Gudang dan proses pemenuhan.</p></div>
                @if($stats['pending_requests'] > 0)
                    <span class="rounded-full bg-amber-500 px-2 py-0.5 text-xs font-bold text-white">{{ $stats['pending_requests'] }}</span>
                @endif
            </div>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50/80 text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-6 py-3">Referensi</th>
                    <th class="px-6 py-3">Outlet / PIC</th>
                    <th class="px-6 py-3">Barang Diminta</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Status proses</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($requests as $transferRequest)
                <tr class="hover:bg-gray-50/50 transition-colors">
                    <td class="px-6 py-4">
                        <span class="font-semibold text-gray-800">{{ $transferRequest->reference }}</span>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $transferRequest->requested_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '—' }}</p>
                        <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold {{ $transferRequest->priority === 'urgent' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">{{ $transferRequest->priority === 'urgent' ? 'URGENT' : 'NORMAL' }}</span>
                        @if($transferRequest->market_request_path)
                            <a href="{{ route('inventory.transfers.requests.market-request', $transferRequest) }}" class="mt-1 inline-flex items-center gap-1 text-[10px] font-semibold text-blue-700 hover:underline"><span class="material-symbols-outlined text-[14px]">description</span>Lampiran market request</a>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <span class="font-medium text-gray-700">{{ $transferRequest->location->name }}</span>
                        <p class="text-xs text-gray-400">{{ $transferRequest->requester?->name }}</p>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex flex-wrap gap-1">
                            @foreach($transferRequest->items->take(3) as $item)
                            <span class="rounded-lg bg-gray-100 px-2 py-0.5 text-xs text-gray-700">{{ $item->product->name }} ({{ \App\Support\QuantityFormatter::format($item->quantity) }} {{ $item->product->unit->symbol }})</span>
                            @endforeach
                            @if($transferRequest->items->count() > 3)
                            <span class="text-xs text-gray-400">+{{ $transferRequest->items->count() - 3 }} lagi</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $transferRequest->status === 'waiting_purchase' ? 'bg-violet-100 text-violet-800' : ($transferRequest->transfer?->status === 'received' ? 'bg-emerald-100 text-emerald-800' : ($transferRequest->status === 'dispatched' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800')) }}">
                            {{ $transferRequest->status === 'waiting_purchase' ? 'Menunggu pengadaan' : ($transferRequest->transfer?->status === 'received' ? 'Sudah diterima' : ($transferRequest->status === 'dispatched' ? 'Dalam perjalanan' : 'Menunggu pemeriksaan gudang')) }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        @if($transferRequest->status === 'waiting_purchase' && $transferRequest->purchaseRequests->isNotEmpty())
                            @php
                                $latestPurchaseRequest = $transferRequest->purchaseRequests->sortByDesc('created_at')->first();
                            @endphp
                            <span class="text-xs text-violet-800">{{ $latestPurchaseRequest->status === 'pending_approval' ? 'PR menunggu Management' : ($latestPurchaseRequest->status === 'approved' ? 'PR disetujui · menunggu barang' : 'PR ditolak') }}</span>
                        @elseif($transferRequest->transfer)
                            <a href="{{ route('inventory.transfers.show', $transferRequest->transfer) }}" class="text-xs font-semibold text-[#DC143C] hover:underline">Lihat transfer &rarr;</a>
                        @else
                            <span class="text-xs text-gray-500">Sedang diperiksa SPV Gudang</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-10 text-center text-gray-400">
                        <span class="material-symbols-outlined text-[32px] block mb-2">check_circle</span>
                        Semua permintaan outlet sudah diproses.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-gray-100 px-6 py-3">{{ $requests->links() }}</div>
    </div>
    @endif

    {{-- Transfer History Table --}}
    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-gray-500">local_shipping</span>
                <h2 class="font-semibold text-gray-800">Riwayat Transfer</h2>
                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600">{{ $transfers->total() }} transfer</span>
            </div>
        </div>
        <div class="flex items-start gap-2 border-b border-emerald-100 bg-emerald-50/60 px-6 py-3 text-xs leading-relaxed text-emerald-900">
            <span class="material-symbols-outlined text-[17px]">info</span>
            <p><strong>Dalam perjalanan</strong> berarti stok sudah keluar dari gudang. Stok outlet baru bertambah setelah PIC mencatat jumlah yang diterima.</p>
        </div>
        <div class="overflow-x-auto">
        <table class="w-full min-w-[1050px] text-left text-sm">
            <thead class="bg-gray-50/80 text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-6 py-3">Referensi</th>
                    <th class="px-6 py-3">Dari → Ke</th>
                    <th class="px-6 py-3">Dibuat / disetujui</th>
                    <th class="px-6 py-3">Waktu Kirim</th>
                    <th class="px-6 py-3">Barang</th>
                    <th class="px-6 py-3">Status</th>
                    @if($isPic && $canReceive)<th class="px-6 py-3">Tindakan Outlet</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @php
                    $statusMap = [
                        'pending_approval'       => ['label' => 'Menunggu SPV Gudang', 'class' => 'bg-violet-100 text-violet-800'],
                        'in_transit'             => ['label' => 'Dalam perjalanan',   'class' => 'bg-amber-100 text-amber-800'],
                        'partially_received'     => ['label' => 'Diterima sebagian',  'class' => 'bg-blue-100 text-blue-800'],
                        'discrepancy_open'       => ['label' => 'Discrepancy terbuka', 'class' => 'bg-red-100 text-red-800'],
                        'received'               => ['label' => 'Diterima',            'class' => 'bg-green-100 text-green-800'],
                        'received_with_discrepancy' => ['label' => 'Selesai (selisih diputuskan)', 'class' => 'bg-purple-100 text-purple-800'],
                    ];
                @endphp
                @forelse($transfers as $transfer)
                @php $st = $statusMap[$transfer->status] ?? ['label' => $transfer->status, 'class' => 'bg-gray-100 text-gray-700']; @endphp
                @if($transfer->status === 'in_transit' && $transfer->expected_arrival_at?->isPast()) @php $st = ['label' => 'Terlambat', 'class' => 'bg-rose-100 text-rose-800']; @endphp @endif
                <tr class="hover:bg-gray-50/50 transition-colors">
                    <td class="px-6 py-4">
                        <a href="{{ route('inventory.transfers.show', $transfer) }}" class="font-semibold text-[#DC143C] hover:underline">{{ $transfer->reference }}</a>
                        <p class="mt-1 text-[11px] text-gray-400">Dibuat {{ $transfer->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-1 text-sm font-medium text-gray-700">
                            <span class="material-symbols-outlined text-[14px] text-gray-400">warehouse</span>
                            {{ $transfer->sourceLocation->name }}
                            <span class="material-symbols-outlined text-[14px] text-gray-400">arrow_forward</span>
                            {{ $transfer->destinationLocation->name }}
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <div class="flex h-7 w-7 items-center justify-center rounded-full bg-[#DC143C]/10 text-xs font-bold text-[#DC143C]">
                                {{ strtoupper(substr($transfer->preparedBy?->name ?? $transfer->dispatcher?->name ?? '?', 0, 1)) }}
                            </div>
                            <div>
                                <span class="text-gray-700">{{ $transfer->preparedBy?->name ?? $transfer->dispatcher?->name ?? '—' }}</span>
                                <p class="text-xs text-gray-500">{{ $transfer->prepared_by && $transfer->prepared_by === $transfer->approved_by ? 'Disiapkan & disetujui SPV Gudang' : 'Disiapkan Staff Gudang' }}</p>
                                @if($transfer->approver)
                                    <p class="text-xs text-emerald-700">Disetujui SPV Gudang: {{ $transfer->approver->name }}</p>
                                @elseif($transfer->status === 'pending_approval')
                                    <p class="text-xs text-violet-700">Belum disetujui SPV Gudang</p>
                                @elseif($transfer->dispatched_at)
                                    <p class="text-xs text-emerald-700">Sudah dikirim dari gudang</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-gray-500">
                        {{ $transfer->dispatched_at?->timezone('Asia/Jakarta')->format('d M Y') ?? 'Menunggu persetujuan' }}
                        @if($transfer->dispatched_at)<p class="text-xs text-gray-400">{{ $transfer->dispatched_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>@endif
                        @if($transfer->expected_arrival_at)<p class="mt-1 text-[10px] {{ $transfer->status === 'in_transit' && $transfer->expected_arrival_at->isPast() ? 'font-semibold text-rose-700' : 'text-gray-400' }}">ETA {{ $transfer->expected_arrival_at->timezone('Asia/Jakarta')->format('d M H:i') }} WIB</p>@endif
                    </td>
                    <td class="px-6 py-4">
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ $transfer->items->count() }} produk</span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $st['class'] }}">{{ $st['label'] }}</span>
                    </td>
                    @if($isPic && $canReceive)
                    <td class="px-6 py-4">
                        @if(in_array($transfer->status, ['in_transit', 'partially_received', 'discrepancy_open'], true))
                            <a href="{{ route('inventory.transfers.show', $transfer) }}#receipt-form" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                <span class="material-symbols-outlined text-[16px]">fact_check</span> Konfirmasi diterima
                            </a>
                        @else
                            <span class="text-xs text-gray-400">Tidak perlu tindakan</span>
                        @endif
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $isPic && $canReceive ? 7 : 6 }}" class="px-6 py-10 text-center text-gray-400">
                        <span class="material-symbols-outlined text-[40px] block mb-2">local_shipping</span>
                        Belum ada data transfer stok.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div class="border-t border-gray-100 px-6 py-3">{{ $transfers->links() }}</div>
    </div>

</section>
@endsection
