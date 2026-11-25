@csrf
<section class="space-y-4 p-4 sm:space-y-5 sm:p-6">
    <div>
        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">01 · Informasi permintaan</p>
        @if($locations->count() > 1)
            <label class="mt-3 block text-xs font-semibold text-slate-700">Outlet tujuan <span class="text-rose-600">*</span>
                <select name="location_id" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">
                    @foreach($locations as $location)<option value="{{ $location->id }}" @selected((string) old('location_id', $selectedLocationId) === (string) $location->id)>{{ $location->name }}</option>@endforeach
                </select>
            </label>
        @else
            <div class="mt-3 flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-semibold text-slate-800"><span class="material-symbols-outlined text-[18px] text-slate-400">location_on</span>{{ $locations->first()?->name ?? 'Lokasi outlet' }}<span class="ml-auto text-[10px] font-medium text-slate-400">Outlet akun Anda</span></div>
        @endif

        <fieldset class="mt-4">
            <legend class="text-xs font-semibold text-slate-700">Prioritas permintaan <span class="text-rose-600">*</span></legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                <label class="group flex cursor-pointer items-stretch gap-2.5">
                    <input class="peer mt-4 h-4 w-4 shrink-0 accent-slate-700" type="radio" name="priority" value="normal" @checked(old('priority', 'normal') === 'normal') required>
                    <span class="flex min-h-[88px] flex-1 items-start rounded-lg border border-slate-200 bg-white p-3 transition peer-checked:border-slate-500 peer-checked:bg-slate-50 peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30 group-hover:border-slate-300">
                        <span><span class="block text-sm font-semibold text-slate-800">Normal</span><span class="mt-1 block text-[11px] leading-relaxed text-slate-500">Diproses sesuai urutan permintaan.</span></span>
                    </span>
                </label>
                <label class="group flex cursor-pointer items-stretch gap-2.5">
                    <input class="peer mt-4 h-4 w-4 shrink-0 accent-amber-600" type="radio" name="priority" value="urgent" @checked(old('priority') === 'urgent')>
                    <span class="flex min-h-[88px] flex-1 items-start rounded-lg border border-amber-200 bg-amber-50/60 p-3 transition peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500/25 group-hover:border-amber-300">
                        <span><span class="flex items-center gap-1.5 text-sm font-semibold text-amber-900">Urgent<span class="material-symbols-outlined text-[16px] leading-none">priority_high</span></span><span class="mt-1 block text-[11px] leading-relaxed text-amber-800">Ditempatkan lebih awal di antrean gudang.</span></span>
                    </span>
                </label>
            </div>
            <div class="mt-3 flex items-start gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                <span class="material-symbols-outlined mt-0.5 text-[16px] leading-none text-slate-500">info</span>
                <p class="text-[10px] leading-relaxed text-slate-600">Pilihan prioritas mengatur urutan pemeriksaan. Gudang tetap memeriksa stok yang tersedia sebelum menyiapkan barang.</p>
            </div>
        </fieldset>
    </div>

    <div class="border-t border-slate-100 pt-4 sm:pt-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div><p class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">02 · Rincian barang</p><h2 class="mt-1 text-sm font-semibold text-slate-900">Barang yang dibutuhkan</h2></div>
            <button type="button" data-request-add class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-primary/40 hover:bg-rose-50 hover:text-primary"><span class="material-symbols-outlined text-[16px]">add</span>Tambah barang</button>
        </div>
        <div data-request-items class="mt-3 space-y-2"></div>
    </div>

    <div class="border-t border-slate-100 pt-4 sm:pt-5">
        <label class="block text-xs font-semibold text-slate-700">Lampiran market request <span class="font-normal text-slate-400">(opsional)</span>
            <input type="file" name="market_request" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700">
            <span class="mt-1 block text-[10px] font-normal text-slate-500">PDF, gambar, atau Word · maksimum 10 MB. Lampiran dapat dilihat SPV Gudang.</span>
        </label>
    </div>

    <div class="border-t border-slate-100 pt-4 sm:pt-5">
        <label class="block text-xs font-semibold text-slate-700">Catatan untuk gudang <span class="font-normal text-slate-400">(opsional)</span>
            <textarea name="notes" rows="3" maxlength="5000" placeholder="Tambahkan informasi kebutuhan atau catatan pengiriman..." class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15">{{ old('notes') }}</textarea>
        </label>
    </div>
</section>

<footer class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
    <p class="text-[10px] leading-relaxed text-slate-500">Permintaan akan masuk ke antrean gudang dan belum mengubah saldo stok.</p>
    <button class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#DC143C] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#b01030] focus:outline-none focus:ring-2 focus:ring-[#DC143C]/25">
        <span class="material-symbols-outlined text-[17px]">send</span>Kirim permintaan
    </button>
</footer>
