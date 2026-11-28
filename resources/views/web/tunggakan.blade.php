@extends('layouts.app')
@use('App\Support\Tampilan')

@section('title', 'Tunggakan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Tunggakan</h1>
            <p class="lead">Tagihan yang sudah lewat jatuh tempo. Denda dihitung sampai hari ini: 2% per minggu, paling banyak 10%.</p>
        </div>
    </div>

    <section class="stats" aria-label="Ringkasan tunggakan">
        <div class="card stat {{ $tunggakan->isNotEmpty() ? 'stat-alert' : '' }}">
            <div class="stat-top">
                <span class="stat-label">Total tunggakan hari ini</span>
                <span class="stat-icon" aria-hidden="true">
                    <x-icon name="{{ $tunggakan->isNotEmpty() ? 'alert' : 'shield-check' }}" class="icon icon-sm" />
                </span>
            </div>
            <p class="stat-value">@rupiah($total)</p>
            <p class="stat-note">Sudah termasuk denda keterlambatan</p>
        </div>
        <div class="card stat">
            <div class="stat-top">
                <span class="stat-label">Tagihan menunggak</span>
                <span class="stat-icon" aria-hidden="true"><x-icon name="receipt" class="icon icon-sm" /></span>
            </div>
            <p class="stat-value">{{ $tunggakan->count() }}</p>
            <p class="stat-note">Dari {{ $tunggakan->pluck('penyewa')->unique()->count() }} penyewa</p>
        </div>
    </section>

    <section class="card" aria-label="Daftar tunggakan">
        @if ($tunggakan->isEmpty())
            <div class="empty">
                <span class="empty-icon" aria-hidden="true"><x-icon name="check-circle" /></span>
                <h3>Tidak ada tunggakan</h3>
                <p>Semua penyewa membayar tepat waktu.</p>
            </div>
        @else
            <ul class="list">
                @foreach ($tunggakan as $t)
                    <li class="list-item">
                        <span class="avatar" aria-hidden="true">{{ Tampilan::inisial($t['penyewa']) }}</span>
                        <div class="grow">
                            <div class="title-row">
                                <p class="title">{{ $t['penyewa'] }}</p>
                                <span class="amount">@rupiah($t['total_hari_ini'])</span>
                            </div>
                            <div class="meta">
                                <x-hunian :properti="$t['properti']" :kamar="$t['kamar']" :showKategori="true" />
                                <span>Tagihan @periode($t['periode'])</span>
                            </div>
                            <div class="meta">
                                <span>Jatuh tempo @tanggal($t['jatuh_tempo'])</span>
                                <span class="badge badge-danger">telat {{ $t['hari_telat'] }} hari, denda {{ $t['persen_denda'] }}%</span>
                            </div>
                            <div class="arrears-breakdown">
                                <span>Sewa @rupiah($t['jumlah'])</span>
                                <span>+ denda @rupiah($t['denda_hari_ini'])</span>
                                <span>= <strong class="amount">@rupiah($t['total_hari_ini'])</strong></span>
                            </div>
                        </div>
                        <div class="row-actions">
                            <a class="btn btn-primary btn-sm" href="{{ route('tagihan.show', $t['invoice_id']) }}"><x-icon name="wallet" class="icon icon-sm" /> Catat pembayaran</a>
                            @include('web.partials.tombol-wa', [
                                'telepon' => $t['telepon'],
                                'nama' => $t['penyewa'],
                                'properti' => $t['properti'],
                                'kamar' => $t['kamar'],
                                'periode' => $t['periode'],
                                'total' => $t['total_hari_ini'],
                                'persen' => $t['persen_denda'],
                            ])
                            <a class="btn btn-ghost btn-sm" href="tel:{{ $t['telepon'] }}" aria-label="Telepon {{ $t['penyewa'] }}"><x-icon name="phone" class="icon icon-sm" /> Telepon</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
