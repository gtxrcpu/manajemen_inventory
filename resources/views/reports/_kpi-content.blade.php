@php
    $kpiExportFilters = array_merge($filters, ['report' => 'kpi']);
    $kpiNumber = fn ($value, $decimals = 1) => $value === null ? 'N/A' : number_format((float) $value, $decimals, ',', '.');
    $metricNames = [
        'accuracy' => ['Akurasi Stok', 'fact_check', 'Baris opname tanpa selisih dibanding seluruh baris yang dihitung.'],
        'health' => ['Kesehatan Stok', 'health_and_safety', 'Item-lokasi aktif dengan saldo di atas batas minimum.'],
        'fulfillment' => ['Pemenuhan Transfer', 'local_shipping', 'Kuantitas yang diterima outlet dibanding jumlah yang diminta.'],
        'waste' => ['Penyusutan & Limbah', 'delete_sweep', 'Disposal expired/rusak dan selisih minus dibanding Stock Out.'],
        'receipt_quality' => ['Penerimaan Supplier', 'inventory', 'Kuantitas layak diterima dibanding barang yang datang.'],
    ];
@endphp

<div class="space-y-5">
    <form method="GET" action="{{ route('reports.index') }}" data-auto-filter class="report-card p-4 sm:p-5">
        <input type="hidden" name="report" value="kpi">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Kinerja periode {{ $kpiData['periodLabel'] }}</h2>
                <p class="text-xs text-slate-500">Perubahan filter langsung memperbarui angka KPI.</p>
            </div>
            @if($picLocation)
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800">Lokasi tugas: {{ $picLocation->name }}</span>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold text-slate-600">Periode cepat</span>
                <select name="period" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-[#DC143C] focus:outline-none">
                    @foreach(['this_month' => 'Bulan Ini', 'last_7_days' => '7 Hari Terakhir', 'last_30_days' => '30 Hari Terakhir', 'last_month' => 'Bulan Lalu', 'custom' => 'Rentang Kustom'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['period'] ?? 'this_month') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold text-slate-600">Tanggal mulai</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" onchange="this.form.elements.period.value='custom'" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-[#DC143C] focus:outline-none">
            </label>
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold text-slate-600">Tanggal selesai</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" onchange="this.form.elements.period.value='custom'" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-[#DC143C] focus:outline-none">
            </label>
            @unless(auth()->user()->isLocationScopedUser())
                <label class="block sm:col-span-2 xl:col-span-1">
                    <span class="mb-1 block text-[11px] font-semibold text-slate-600">Lokasi</span>
                    <select name="location_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-[#DC143C] focus:outline-none">
                        <option value="all" @selected(($filters['location_id'] ?? null) === 'all')>Semua Lokasi</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected(($filters['location_id'] ?? '') == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <div class="sm:col-span-2 xl:col-span-1">
                    <span class="mb-1 block text-[11px] font-semibold text-slate-600">Lokasi</span>
                    <div class="rounded-xl border border-blue-100 bg-blue-50 px-3 py-2.5 text-sm font-semibold text-blue-900">{{ $picLocation?->name ?? $locations->first()?->name ?? 'Lokasi tugas' }}</div>
                </div>
            @endunless
            <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-1">
                <button type="button" data-report-export="xlsx" data-export-url="{{ route('reports.export', array_merge($kpiExportFilters, ['format' => 'xlsx'])) }}" class="inline-flex min-h-[42px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100">
                    <span class="material-symbols-outlined text-[18px]">table_view</span> Excel
                </button>
                <button type="button" data-report-export="pdf" data-export-url="{{ route('reports.export', array_merge($kpiExportFilters, ['format' => 'pdf'])) }}" class="inline-flex min-h-[42px] flex-1 items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-100">
                    <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span> PDF
                </button>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @foreach($metricNames as $key => [$label, $icon, $description])
            @php($metric = $kpiData['metrics'][$key])
            @php($value = $metric['value'])
            @php($targetMet = $value !== null && $metric['meets_target'])
            @php($farFromTarget = $value !== null && ($metric['direction'] === 'high' ? $value < $metric['target'] * 0.8 : $value > $metric['target'] * 2))
            @php($badgeClass = $value === null ? 'bg-slate-100 text-slate-600' : ($targetMet ? 'bg-emerald-100 text-emerald-800' : ($farFromTarget ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')))
            <article class="report-card flex min-h-[190px] flex-col p-4 sm:p-5" title="{{ $description }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                        <p class="mt-2 font-poppins text-2xl font-bold text-slate-900">{{ $value === null ? 'N/A' : $kpiNumber($value).'%' }}</p>
                    </div>
                    <span class="material-symbols-outlined rounded-xl bg-slate-100 p-2 text-[21px] text-slate-600">{{ $icon }}</span>
                </div>
                <div class="mt-2 flex items-center justify-between gap-2">
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $badgeClass }}">{{ $value === null ? 'Belum ada data' : ($targetMet ? 'Memenuhi target' : 'Di bawah target') }}</span>
                    <span class="text-[11px] text-slate-500">Target {{ $metric['direction'] === 'low' ? '≤' : '≥' }} {{ $kpiNumber($metric['target'], 0) }}%</span>
                </div>
                <dl class="mt-auto space-y-1 border-t border-slate-100 pt-3">
                    @foreach($metric['details'] as $detail)
                        <div class="flex items-start justify-between gap-2 text-[11px]">
                            <dt class="text-slate-500">{{ $detail['label'] }}</dt>
                            <dd class="text-right font-semibold text-slate-800">{{ is_numeric($detail['value']) ? \App\Support\QuantityFormatter::format($detail['value']) : $detail['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </article>
        @endforeach
    </div>

    <section class="report-card overflow-hidden">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h2 class="text-base font-bold text-slate-900">Perbandingan Performa Lokasi</h2>
            <p class="mt-1 text-xs text-slate-500">Akurasi ditampilkan sebagai persentase; kasus kritis dan kuantitas limbah memakai skala relatif per metrik.</p>
        </div>
        @if($kpiData['chartRows']->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Belum ada lokasi aktif dalam cakupan akun ini.</p>
        @else
            <div class="space-y-5 p-4 sm:p-5">
                <div class="flex flex-wrap gap-4 text-[11px] font-semibold text-slate-600">
                    <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-full bg-blue-600"></i>Akurasi stok (%)</span>
                    <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-full bg-amber-500"></i>Item kritis (relatif)</span>
                    <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-full bg-rose-600"></i>Disposal / selisih (relatif)</span>
                </div>
                @foreach($kpiData['chartRows'] as $row)
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-[150px_1fr] sm:items-center sm:gap-4">
                        <div class="truncate text-sm font-semibold text-slate-800" title="{{ $row['location'] }}">{{ $row['location'] }}</div>
                        <div class="space-y-2">
                            <div class="flex items-center gap-2" title="Akurasi {{ $row['accuracy'] === null ? 'N/A' : $kpiNumber($row['accuracy']).'%' }}">
                                <span class="w-20 shrink-0 text-[10px] text-slate-500 sm:hidden">Akurasi</span>
                                <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-blue-600 transition-[width] duration-500" style="width: {{ min(100, max(0, (float) ($row['accuracy'] ?? 0))) }}%"></div></div>
                                <span class="w-14 text-right text-[11px] font-semibold text-slate-700">{{ $row['accuracy'] === null ? 'N/A' : $kpiNumber($row['accuracy']).'%' }}</span>
                            </div>
                            <div class="flex items-center gap-2" title="{{ $row['critical'] }} item kritis">
                                <span class="w-20 shrink-0 text-[10px] text-slate-500 sm:hidden">Kritis</span>
                                <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-amber-500 transition-[width] duration-500" style="width: {{ $row['critical_bar'] }}%"></div></div>
                                <span class="w-14 text-right text-[11px] font-semibold text-slate-700">{{ $row['critical'] }}</span>
                            </div>
                            <div class="flex items-center gap-2" title="Disposal / selisih {{ \App\Support\QuantityFormatter::format($row['shrinkage']) }}">
                                <span class="w-20 shrink-0 text-[10px] text-slate-500 sm:hidden">Limbah</span>
                                <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-rose-600 transition-[width] duration-500" style="width: {{ $row['shrinkage_bar'] }}%"></div></div>
                                <span class="w-14 text-right text-[11px] font-semibold text-slate-700">{{ \App\Support\QuantityFormatter::format($row['shrinkage']) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="report-card overflow-hidden">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h2 class="text-base font-bold text-slate-900">Rincian KPI per Lokasi</h2>
            <p class="mt-1 text-xs text-slate-500">Saldo kritis dihitung dari stok aktual dan batas minimum yang berlaku.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500"><tr>
                    <th class="px-4 py-3">Lokasi</th><th class="px-4 py-3 text-right">Total SKU Aktif</th><th class="px-4 py-3 text-right">Item Stok Kritis</th><th class="px-4 py-3 text-right">Akurasi Opname</th><th class="px-4 py-3 text-right">Pemenuhan Transfer</th><th class="px-4 py-3 text-right">Disposal / Selisih</th><th class="px-4 py-3">Status Performa</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kpiData['locationRows'] as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $row['location'] }}<span class="ml-2 rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-medium uppercase text-slate-500">{{ $row['type'] }}</span></td>
                            <td class="px-4 py-3 text-right">{{ number_format($row['active_skus'], 0, ',', '.') }}</td><td class="px-4 py-3 text-right {{ $row['critical'] ? 'font-bold text-amber-700' : '' }}">{{ number_format($row['critical'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">{{ $row['accuracy'] === null ? 'N/A' : $kpiNumber($row['accuracy']).'%' }}</td><td class="px-4 py-3 text-right">{{ $row['fulfillment'] === null ? 'N/A' : $kpiNumber($row['fulfillment']).'%' }}</td>
                            <td class="px-4 py-3 text-right">{{ \App\Support\QuantityFormatter::format($row['shrinkage']) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $row['performance'] === 'Sesuai target' ? 'bg-emerald-100 text-emerald-800' : ($row['performance'] === 'Belum ada data' ? 'bg-slate-100 text-slate-600' : ($row['performance'] === 'Perlu perhatian' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')) }}">{{ $row['performance'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada lokasi dalam filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="report-card overflow-hidden">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h2 class="text-base font-bold text-slate-900">10 SKU dengan Masalah Terbanyak</h2>
            <p class="mt-1 text-xs text-slate-500">Selisih opname dan disposal mengikuti periode filter; lokasi kritis menunjukkan kondisi stok saat ini.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[740px] text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">#</th><th class="px-4 py-3">SKU / Produk</th><th class="px-4 py-3 text-right">Baris Selisih</th><th class="px-4 py-3 text-right">Lokasi Kritis Saat Ini</th><th class="px-4 py-3 text-right">Jumlah Disposal</th><th class="px-4 py-3 text-right">Kasus Disposal</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kpiData['topProducts'] as $index => $product)
                        <tr><td class="px-4 py-3 text-slate-400">{{ $index + 1 }}</td><td class="px-4 py-3"><span class="font-mono text-[10px] text-slate-500">{{ $product->sku }}</span><span class="ml-2 font-semibold text-slate-900">{{ $product->name }}</span></td><td class="px-4 py-3 text-right">{{ $product->variance_rows }} <span class="text-slate-500">({{ \App\Support\QuantityFormatter::format($product->variance_quantity) }} {{ $product->unit }})</span></td><td class="px-4 py-3 text-right">{{ $product->critical_locations }}</td><td class="px-4 py-3 text-right">{{ \App\Support\QuantityFormatter::format($product->disposal_quantity) }} {{ $product->unit }}</td><td class="px-4 py-3 text-right">{{ $product->disposal_cases }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada SKU bermasalah pada cakupan lokasi yang dipilih.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <p class="px-1 text-[11px] leading-relaxed text-slate-500">KPI memakai transaksi yang sudah disetujui atau diposting ke pergerakan stok. Target standar: akurasi ≥98%, kesehatan ≥90%, pemenuhan transfer ≥95%, penyusutan ≤2%, dan penerimaan supplier ≥98%. Perbandingan antar lokasi hanya memakai lokasi dalam cakupan akses akun.</p>
</div>
