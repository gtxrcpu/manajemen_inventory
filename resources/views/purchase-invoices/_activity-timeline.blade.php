@php
    $activityLabels = [
        'purchase_invoice.created' => 'Faktur dibuat',
        'purchase_invoice.updated' => 'Draft faktur diperbarui',
        'purchase_invoice.submitted' => 'Faktur dikirim untuk ditinjau',
        'purchase_invoice.accepted' => 'Faktur disetujui Finance',
        'purchase_invoice.rejected' => 'Faktur ditolak',
        'purchase_invoice.revision_required' => 'Finance meminta revisi',
        'purchase_invoice.payment_recorded' => 'Pembayaran dicatat',
        'purchase_invoice.payment_reversed' => 'Pembayaran dibalik',
        'purchase_invoice.receipts_linked' => 'Penerimaan barang ditautkan',
    ];
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs md:p-5" aria-label="Riwayat aktivitas faktur">
    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Riwayat aktivitas</h2>
            <p class="mt-0.5 text-xs text-slate-500">Nama akun, keputusan, dan transaksi faktur.</p>
        </div>
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $auditTrail->count() }} catatan</span>
    </div>

    <ol class="mt-1 grid gap-3 divide-y divide-slate-100 md:grid-cols-2 md:divide-y-0 xl:grid-cols-3">
        @forelse($auditTrail as $entry)
            @php
                $changes = is_array($entry->changes) ? $entry->changes : [];
                $paidTotalAfter = (float) ($changes['paid_total_after'] ?? 0);
                $remainingAfter = max(0, (float) $invoice->document_total - $paidTotalAfter);
            @endphp
            <li class="border-t border-slate-100 py-3 md:rounded-xl md:border md:p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-800">{{ $activityLabels[$entry->action] ?? 'Aktivitas faktur' }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $entry->actor?->name ?? 'Pengguna dihapus' }} &middot; {{ $entry->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                    </div>
                    @if(in_array($entry->action, ['purchase_invoice.accepted', 'purchase_invoice.rejected', 'purchase_invoice.revision_required'], true))
                        <span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-semibold {{ $entry->action === 'purchase_invoice.accepted' ? 'bg-emerald-50 text-emerald-700' : ($entry->action === 'purchase_invoice.rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">{{ $entry->action === 'purchase_invoice.accepted' ? 'Disetujui' : ($entry->action === 'purchase_invoice.rejected' ? 'Ditolak' : 'Revisi') }}</span>
                    @endif
                </div>

                @if(in_array($entry->action, ['purchase_invoice.accepted', 'purchase_invoice.rejected', 'purchase_invoice.revision_required'], true))
                    @if(!empty($changes['review_category']))<p class="mt-1 text-xs text-slate-600">Kategori: {{ str_replace('_', ' ', $changes['review_category']) }}</p>@endif
                    @if(!empty($changes['review_note']))<p class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-700">{{ $changes['review_note'] }}</p>@endif
                @elseif(in_array($entry->action, ['purchase_invoice.payment_recorded', 'purchase_invoice.payment_reversed'], true))
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                        <span>{{ $entry->action === 'purchase_invoice.payment_reversed' ? 'Nilai reversal' : 'Jumlah dibayar' }}: <strong class="text-slate-800">Rp {{ number_format((float) ($changes['amount'] ?? 0), 2, ',', '.') }}</strong></span>
                        <span>Total terbayar setelah transaksi: <strong class="text-emerald-700">Rp {{ number_format($paidTotalAfter, 2, ',', '.') }}</strong></span>
                        <span>Sisa tagihan: <strong class="text-rose-700">Rp {{ number_format($remainingAfter, 2, ',', '.') }}</strong></span>
                    </div>
                    @if(!empty($changes['method']))<p class="mt-1 text-xs text-slate-500">Metode: {{ str_replace('_', ' ', $changes['method']) }}@if(!empty($changes['reference'])) &middot; Ref: {{ $changes['reference'] }}@endif</p>@endif
                    @if(!empty($changes['reason']))<p class="mt-1 text-xs text-amber-800">Alasan reversal: {{ $changes['reason'] }}</p>@endif
                @elseif($entry->action === 'purchase_invoice.created' && isset($changes['document_total']))
                    <p class="mt-1 text-xs text-slate-600">Nilai faktur: <strong class="text-slate-800">Rp {{ number_format((float) $changes['document_total'], 2, ',', '.') }}</strong></p>
                @endif
            </li>
        @empty
            <li class="py-4 text-sm text-slate-500">Belum ada aktivitas tercatat.</li>
        @endforelse
    </ol>
</section>
