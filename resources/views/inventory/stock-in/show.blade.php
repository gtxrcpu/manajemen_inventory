@extends('layouts.dashboard')

@php $pageTitle = 'Detail Penerimaan '.$receipt->reference.' — Technolife'; @endphp

{{-- ======================================================================= --}}
{{-- MOBILE CONTENT (< lg)                                                   --}}
{{-- ======================================================================= --}}
@section('mobile-content')
<main class="w-full p-4 space-y-4">
    <!-- Back Button -->
    <a href="{{ route('inventory.stock-in.index') }}"
       class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
        <span class="material-symbols-outlined text-[16px]">arrow_back</span>
        <span>Kembali ke Stock In</span>
    </a>

    @if(session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 flex items-center gap-2 text-xs text-emerald-800">
            <span class="material-symbols-outlined text-emerald-600 text-[18px]">check_circle</span>
            <p class="font-medium">{{ session('status') }}</p>
        </div>
    @endif

    <!-- Main Card -->
    <section class="rounded-2xl border border-outline bg-white p-4 shadow-xs space-y-4">
        <!-- Top Title & Badge -->
        <div class="flex items-start justify-between gap-2 border-b border-outline/50 pb-3">
            <div>
                <span class="text-[10px] font-semibold uppercase tracking-wider text-secondary">Dokumen Penerimaan</span>
                <h1 class="font-mono text-lg font-bold text-on-surface mt-0.5">{{ $receipt->reference }}</h1>
            </div>
            @include('inventory.stock-in._status-badge', ['receipt' => $receipt])
        </div>

        <!-- Meta Grid -->
        <dl class="grid grid-cols-2 gap-3 text-xs">
            <div class="bg-surface-container-low rounded-xl p-2.5">
                <dt class="text-[10px] text-secondary font-medium uppercase">Tanggal Diterima</dt>
                <dd class="mt-0.5 font-semibold text-on-surface">{{ $receipt->received_at->format('d M Y') }}</dd>
            </div>
            <div class="bg-surface-container-low rounded-xl p-2.5">
                <dt class="text-[10px] text-secondary font-medium uppercase">Lokasi Gudang</dt>
                <dd class="mt-0.5 font-semibold text-on-surface truncate">{{ $receipt->location->name }}</dd>
            </div>
            <div class="bg-surface-container-low rounded-xl p-2.5">
                <dt class="text-[10px] text-secondary font-medium uppercase">Sumber / Vendor</dt>
                <dd class="mt-0.5 font-semibold text-on-surface truncate">
                    {{ $receipt->supplier ? $receipt->supplier->name : $receipt->source }}
                </dd>
            </div>
            <div class="bg-surface-container-low rounded-xl p-2.5">
                <dt class="text-[10px] text-secondary font-medium uppercase">Penerima</dt>
                <dd class="mt-0.5 font-semibold text-on-surface truncate">{{ $receipt->receiver->name }}</dd>
            </div>
            @if($receipt->purchaseInvoice)
                <div class="col-span-2 rounded-xl border border-blue-100 bg-blue-50 p-2.5">
                    <dt class="text-[10px] text-blue-700 font-medium uppercase">Faktur pembanding</dt>
                    <dd class="mt-0.5 font-semibold text-blue-900">{{ $receipt->purchaseInvoice->invoice_number }}</dd>
                </div>
            @elseif($receipt->purchase_order_id)
                <div class="col-span-2 rounded-xl border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-900">Invoice pending ditautkan. Penerimaan ini tetap tercatat di ledger; Purchasing dapat menautkan dokumen nanti.</div>
            @endif
        </dl>

        @if($receipt->purchaseOrder && (auth()->user()->hasPermissionTo('stock.manage') || auth()->user()->hasPermissionTo('purchasing.manage') || auth()->user()->hasPermissionTo('purchase-request.approve')))
            <a href="{{ route('purchasing.orders.show', $receipt->purchaseOrder) }}" class="flex items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 p-3 text-blue-950 transition hover:border-blue-300 hover:bg-blue-100">
                <span class="flex min-w-0 items-center gap-2"><span class="material-symbols-outlined shrink-0 text-blue-700">description</span><span class="min-w-0"><span class="block text-[10px] font-semibold uppercase tracking-wide text-blue-700">Dokumen acuan Purchase Order</span><span class="mt-0.5 block truncate text-sm font-bold">{{ $receipt->purchaseOrder->reference }}</span></span></span>
                <span class="flex shrink-0 items-center gap-1 text-[11px] font-semibold text-blue-800">Lihat PO<span class="material-symbols-outlined text-[16px]">arrow_forward</span></span>
            </a>
        @endif

        @if($receipt->notes)
            <div class="rounded-xl border border-outline/60 bg-surface-container-lowest p-3 text-xs text-secondary">
                <span class="text-[10px] font-semibold uppercase text-secondary/70 block mb-0.5">Catatan:</span>
                @if($receipt->purchaseOrder && str_contains($receipt->notes, $receipt->purchaseOrder->reference) && (auth()->user()->hasPermissionTo('stock.manage') || auth()->user()->hasPermissionTo('purchasing.manage') || auth()->user()->hasPermissionTo('purchase-request.approve')))
                    <p>{{ \Illuminate\Support\Str::before($receipt->notes, $receipt->purchaseOrder->reference) }}<a href="{{ route('purchasing.orders.show', $receipt->purchaseOrder) }}" class="font-semibold text-blue-700 underline decoration-blue-300 underline-offset-2 hover:text-blue-900">{{ $receipt->purchaseOrder->reference }}</a>{{ \Illuminate\Support\Str::after($receipt->notes, $receipt->purchaseOrder->reference) }}</p>
                @else
                    <p>{{ $receipt->notes }}</p>
                @endif
            </div>
        @endif

        @include('inventory.stock-in._decision-panel', ['receipt' => $receipt, 'canApprove' => $canApprove])

        <!-- Items Header -->
        <div class="pt-2">
            <div class="flex items-center justify-between text-xs font-semibold text-on-surface mb-2">
                <span>Rincian Barang ({{ $receipt->items->count() }})</span>
                <span class="text-primary font-bold">Total: {{ \App\Support\QuantityFormatter::format($receipt->items->sum('quantity')) }}</span>
            </div>

            <div class="space-y-2">
                @foreach($receipt->items as $item)
                    <div class="rounded-xl border border-outline/70 p-3 bg-surface-container-lowest text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-on-surface">{{ $item->product->name }}</p>
                                <p class="font-mono text-[11px] text-secondary mt-0.5">{{ $item->product->sku }}</p>
                            </div>
                            <span class="font-bold text-primary text-sm whitespace-nowrap">
                                {{ \App\Support\QuantityFormatter::format($item->quantity) }} {{ $item->product->unit->symbol }}
                            </span>
                        </div>
                        @if($item->delivered_quantity !== null && (float) $item->delivered_quantity !== (float) $item->quantity)
                            <p class="mt-2 text-[11px] text-secondary">Supplier mengirim {{ \App\Support\QuantityFormatter::format($item->delivered_quantity) }} {{ $item->product->unit->symbol }}.</p>
                        @endif
                        @if($item->invoice_quantity !== null)
                            <p class="mt-2 text-[11px] text-secondary">Di faktur: <strong>{{ \App\Support\QuantityFormatter::format($item->invoice_quantity) }} {{ $item->product->unit->symbol }}</strong> · Masuk stok: <strong>{{ \App\Support\QuantityFormatter::format($item->quantity) }} {{ $item->product->unit->symbol }}</strong></p>
                        @endif
                        @if($item->variance_note)
                            <p class="mt-2 rounded-lg bg-amber-50 p-2 text-[11px] text-amber-900">Catatan selisih: {{ $item->variance_note }}</p>
                        @endif
                        <div class="mt-2 pt-2 border-t border-outline/40 flex flex-wrap items-center gap-2 text-[11px] text-secondary">
                            <span>Batch: <b>{{ $item->batch_number ?: '-' }}</b></span>
                            <span>•</span>
                            <span>Exp: <b>{{ $item->expiry_date?->format('d M Y') ?? '-' }}</b></span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</main>
@endsection


{{-- ======================================================================= --}}
{{-- DESKTOP CONTENT (>= lg)                                                 --}}
{{-- ======================================================================= --}}
@section('desktop-content')
<section class="max-w-4xl mx-auto space-y-5">
    <!-- Breadcrumb / Back Link -->
    <div class="flex items-center justify-between">
        <a href="{{ route('inventory.stock-in.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#DC143C] hover:underline">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            <span>Kembali ke Riwayat Stock In</span>
        </a>

        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-[#EAEAEA] bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold rounded-lg shadow-2xs transition-colors">
                <span class="material-symbols-outlined text-[15px]">print</span>
                <span>Cetak Bukti</span>
            </button>
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 flex items-center gap-2.5 text-sm text-emerald-900 shadow-2xs">
            <span class="material-symbols-outlined text-emerald-600 text-[20px]">check_circle</span>
            <span class="font-medium">{{ session('status') }}</span>
        </div>
    @endif

    <!-- Document Card -->
    <div class="rounded-2xl border border-[#EAEAEA] bg-white shadow-[0_4px_16px_rgba(0,0,0,0.04)] overflow-hidden">
        <!-- Document Header Banner -->
        <div class="p-6 border-b border-[#EAEAEA] bg-[#FDFCFB] flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold text-[#DC143C] uppercase tracking-wider mb-1">
                    <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                    <span>Surat Bukti Penerimaan Barang</span>
                </div>
                <h1 class="font-mono text-2xl font-bold text-gray-900">{{ $receipt->reference }}</h1>
                <p class="text-xs text-gray-500 mt-1">Dicatat pada {{ $receipt->created_at->format('d M Y, H:i') }} WIB</p>
            </div>

            <div class="text-right shrink-0">
                @include('inventory.stock-in._status-badge', ['receipt' => $receipt])
            </div>
        </div>

        <!-- Meta Attributes Grid -->
        <div class="p-6 border-b border-[#EAEAEA]">
            <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                <div class="bg-gray-50/70 border border-gray-100 rounded-xl p-3">
                    <dt class="text-[10px] font-semibold uppercase text-gray-400">Tanggal Diterima</dt>
                    <dd class="mt-1 font-semibold text-gray-900 text-sm">{{ $receipt->received_at->format('d M Y') }}</dd>
                </div>
                <div class="bg-gray-50/70 border border-gray-100 rounded-xl p-3">
                    <dt class="text-[10px] font-semibold uppercase text-gray-400">Lokasi Gudang</dt>
                    <dd class="mt-1 font-semibold text-gray-900 text-sm truncate">{{ $receipt->location->name }}</dd>
                </div>
                <div class="bg-gray-50/70 border border-gray-100 rounded-xl p-3">
                    <dt class="text-[10px] font-semibold uppercase text-gray-400">Sumber / Supplier</dt>
                    <dd class="mt-1 font-semibold text-gray-900 text-sm truncate">
                        {{ $receipt->supplier ? $receipt->supplier->name : $receipt->source }}
                    </dd>
                </div>
                <div class="bg-gray-50/70 border border-gray-100 rounded-xl p-3">
                    <dt class="text-[10px] font-semibold uppercase text-gray-400">Petugas Penerima</dt>
                    <dd class="mt-1 font-semibold text-gray-900 text-sm truncate">{{ $receipt->receiver->name }}</dd>
                </div>
            </dl>

            @if($receipt->purchaseOrder && (auth()->user()->hasPermissionTo('stock.manage') || auth()->user()->hasPermissionTo('purchasing.manage') || auth()->user()->hasPermissionTo('purchase-request.approve')))
                <a href="{{ route('purchasing.orders.show', $receipt->purchaseOrder) }}" class="mt-4 flex items-center justify-between gap-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-blue-950 transition hover:border-blue-300 hover:bg-blue-100">
                    <span class="flex min-w-0 items-center gap-3"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-blue-700"><span class="material-symbols-outlined">description</span></span><span class="min-w-0"><span class="block text-[10px] font-semibold uppercase tracking-wide text-blue-700">Dokumen acuan Purchase Order</span><span class="mt-0.5 block truncate text-sm font-bold">{{ $receipt->purchaseOrder->reference }}</span></span></span>
                    <span class="flex shrink-0 items-center gap-1 text-xs font-semibold text-blue-800">Lihat detail PO<span class="material-symbols-outlined text-[17px]">arrow_forward</span></span>
                </a>
            @endif

            @if($receipt->notes)
                <div class="mt-4 rounded-xl border border-gray-200/80 bg-gray-50/50 p-3.5 text-xs text-gray-600">
                    <span class="font-semibold text-gray-700 block mb-0.5">Catatan Tambahan:</span>
                    @if($receipt->purchaseOrder && str_contains($receipt->notes, $receipt->purchaseOrder->reference) && (auth()->user()->hasPermissionTo('stock.manage') || auth()->user()->hasPermissionTo('purchasing.manage') || auth()->user()->hasPermissionTo('purchase-request.approve')))
                        <p>{{ \Illuminate\Support\Str::before($receipt->notes, $receipt->purchaseOrder->reference) }}<a href="{{ route('purchasing.orders.show', $receipt->purchaseOrder) }}" class="font-semibold text-blue-700 underline decoration-blue-300 underline-offset-2 hover:text-blue-900">{{ $receipt->purchaseOrder->reference }}</a>{{ \Illuminate\Support\Str::after($receipt->notes, $receipt->purchaseOrder->reference) }}</p>
                    @else
                        <p>{{ $receipt->notes }}</p>
                    @endif
                </div>
            @endif
        </div>

        <!-- Items Table -->
        <div class="p-6">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-poppins font-semibold text-sm text-gray-900">Daftar Produk Diterima</h2>
                <span class="text-xs font-semibold text-gray-500">
                    Total: {{ \App\Support\QuantityFormatter::format($receipt->items->sum('quantity')) }} Unit Barang
                </span>
            </div>

            <div class="overflow-x-auto rounded-xl border border-[#EAEAEA]">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-[#FBF9F8] border-b border-[#EAEAEA] text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                            <th class="py-3 px-4">SKU</th>
                            <th class="py-3 px-4">Nama Produk</th>
                            <th class="py-3 px-4">Nomor Batch</th>
                            <th class="py-3 px-4">Kedaluwarsa (Expiry)</th>
                            <th class="py-3 px-4 text-right">Jumlah Faktur</th>
                            <th class="py-3 px-4 text-right">Jumlah Datang</th>
                            <th class="py-3 px-4 text-right">Masuk Stok</th>
                            <th class="py-3 px-4">Satuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EAEAEA]">
                        @foreach($receipt->items as $item)
                            <tr class="hover:bg-gray-50/60 transition-colors">
                                <td class="py-3 px-4 font-mono font-medium text-gray-700">{{ $item->product->sku }}</td>
                                <td class="py-3 px-4 font-semibold text-gray-900">{{ $item->product->name }}@if($item->variance_note)<span class="mt-1 block max-w-xs text-[11px] font-normal text-amber-800">{{ $item->variance_note }}</span>@endif</td>
                                <td class="py-3 px-4">
                                    @if($item->batch_number)
                                        <span class="font-mono text-gray-700 bg-gray-100 px-2 py-0.5 rounded text-[11px]">
                                            #{{ $item->batch_number }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-gray-700">
                                    {{ $item->expiry_date?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="py-3 px-4 text-right font-semibold text-gray-700">
                                    {{ $item->invoice_quantity === null ? '—' : \App\Support\QuantityFormatter::format($item->invoice_quantity) }}
                                </td>
                                <td class="py-3 px-4 text-right text-gray-700">
                                    {{ \App\Support\QuantityFormatter::format($item->delivered_quantity ?? $item->quantity) }}
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-gray-900 text-sm">
                                    {{ \App\Support\QuantityFormatter::format($item->quantity) }}
                                </td>
                                <td class="py-3 px-4 text-gray-600">{{ $item->product->unit->symbol }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @include('inventory.stock-in._decision-panel', ['receipt' => $receipt, 'canApprove' => $canApprove])
</section>
@endsection
