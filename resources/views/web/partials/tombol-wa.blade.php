{{-- Tombol pengingat tagihan lewat WhatsApp. Parameter: telepon, nama, properti, kamar, periode, total, persen --}}
@php
    $nomorWa = \App\Support\Tampilan::nomorWhatsapp($telepon);
    $pesanWa = sprintf(
        'Halo %s, kami dari %s ingin mengingatkan tagihan sewa kamar %s untuk %s sebesar %s%s. Terima kasih.',
        $nama,
        $properti,
        $kamar,
        \App\Support\Tampilan::periode($periode),
        \App\Support\Tampilan::rupiah($total),
        $persen > 0 ? " (sudah termasuk denda keterlambatan {$persen}%)" : '',
    );
@endphp
@if ($nomorWa)
    <a class="btn btn-secondary btn-sm" href="https://wa.me/{{ $nomorWa }}?text={{ rawurlencode($pesanWa) }}" target="_blank" rel="noopener">
        <x-icon name="message" class="icon icon-sm" /> Ingatkan via WhatsApp
    </a>
@endif
