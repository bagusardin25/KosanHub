{{-- Badge status tagihan: Lunas / Terlambat n hari / Belum dibayar --}}
@php
    $hariIni = now()->startOfDay();
    $hariTelat = (int) $invoice->jatuh_tempo->startOfDay()->diffInDays($hariIni, false);
@endphp
@if ($invoice->status === \App\Models\Invoice::STATUS_LUNAS)
    <span class="badge badge-success">Lunas</span>
@elseif ($hariTelat > 0)
    <span class="badge badge-danger">Terlambat {{ $hariTelat }} hari</span>
@else
    <span class="badge badge-warning">Belum dibayar</span>
@endif
