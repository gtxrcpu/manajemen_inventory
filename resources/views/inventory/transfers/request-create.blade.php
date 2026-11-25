@extends('layouts.dashboard')
@php($pageTitle = 'Permintaan Stok Outlet')

@section('mobile-content')
<main class="mx-auto w-full max-w-3xl space-y-4 p-4 pb-8">
    <a href="{{ route('inventory.transfers.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-secondary transition hover:text-primary"><span class="material-symbols-outlined text-[16px]">arrow_back</span>Kembali ke distribusi</a>
    <header class="rounded-xl border border-outline bg-white p-4 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-primary">Distribusi · Permintaan outlet</p>
        <h1 class="mt-1 font-poppins text-xl font-semibold text-on-surface">Minta stok ke gudang</h1>
        <p class="mt-1 text-xs leading-relaxed text-secondary">Pilih barang dan jumlah yang dibutuhkan. Permintaan langsung ditinjau SPV Gudang tanpa menunggu approval Management.</p>
    </header>
    @if($errors->any())<div role="alert" class="flex gap-2 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-800"><span class="material-symbols-outlined text-[17px]">error</span><span>{{ $errors->first() }}</span></div>@endif
    <form data-transfer-request method="POST" enctype="multipart/form-data" action="{{ route('inventory.transfers.requests.store') }}" class="overflow-hidden rounded-xl border border-outline bg-white shadow-sm">@include('inventory.transfers._request-form', ['compact' => true])</form>
</main>
@endsection

@section('desktop-content')
<section class="mx-auto max-w-4xl space-y-5">
    <a href="{{ route('inventory.transfers.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-secondary transition hover:text-primary"><span class="material-symbols-outlined text-[18px]">arrow_back</span>Kembali ke distribusi</a>
    <header class="rounded-xl border border-outline bg-white px-7 py-6 shadow-sm">
        <div class="flex items-start gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-primary"><span class="material-symbols-outlined">inventory</span></span>
            <div><p class="text-[10px] font-bold uppercase tracking-[0.16em] text-primary">Distribusi · Permintaan outlet</p><h1 class="mt-1 font-poppins text-2xl font-semibold text-on-surface">Minta stok ke gudang</h1><p class="mt-1 text-sm text-secondary">Permintaan langsung ditinjau SPV Gudang tanpa menunggu approval Management.</p></div>
        </div>
    </header>
    @if($errors->any())<div role="alert" class="flex gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"><span class="material-symbols-outlined">error</span><span>{{ $errors->first() }}</span></div>@endif
    <form data-transfer-request method="POST" enctype="multipart/form-data" action="{{ route('inventory.transfers.requests.store') }}" class="overflow-hidden rounded-xl border border-outline bg-white shadow-sm">@include('inventory.transfers._request-form', ['compact' => false])</form>
</section>
@endsection

@section('page-scripts')
    const products = @json($productOptions);
    document.querySelectorAll('[data-transfer-request]').forEach(form => {
        const target = form.querySelector('[data-request-items]');
        let rowIndex = 0;
        const addRow = () => {
            const row = document.createElement('div');
            row.className = 'grid gap-2 rounded-lg border border-slate-200 bg-slate-50/70 p-3 sm:grid-cols-[minmax(0,1fr)_150px_auto] sm:items-center';

            const productLabel = document.createElement('label');
            productLabel.className = 'block text-[10px] font-semibold text-slate-600';
            productLabel.textContent = 'Barang yang diminta';
            const select = document.createElement('select');
            select.required = true;
            select.name = `items[${rowIndex}][product_id]`;
            select.className = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15';
            select.add(new Option('Pilih produk', ''));
            products.forEach(product => select.add(new Option(`${product.sku} — ${product.name} (${product.unit})`, product.id)));
            productLabel.appendChild(select);

            const quantityLabel = document.createElement('label');
            quantityLabel.className = 'block text-[10px] font-semibold text-slate-600';
            quantityLabel.textContent = 'Jumlah';
            const quantity = document.createElement('input');
            quantity.required = true;
            quantity.type = 'number';
            quantity.min = '0.001';
            quantity.step = '0.001';
            quantity.name = `items[${rowIndex}][quantity]`;
            quantity.placeholder = 'Contoh: 5';
            quantity.className = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold tabular-nums text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15';
            quantityLabel.appendChild(quantity);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'inline-flex items-center justify-center gap-1 rounded-lg px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50';
            remove.innerHTML = '<span class="material-symbols-outlined text-[16px]">delete</span>Hapus';
            remove.addEventListener('click', () => row.remove());

            row.append(productLabel, quantityLabel, remove);
            target.appendChild(row);
            rowIndex++;
        };
        form.querySelector('[data-request-add]').addEventListener('click', addRow);
        addRow();
    });
@endsection
