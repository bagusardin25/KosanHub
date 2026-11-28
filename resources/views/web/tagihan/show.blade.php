@extends('layouts.app')

@php
    $kontrak = $invoice->contract;
    $lunas = $invoice->status === \App\Models\Invoice::STATUS_LUNAS;
@endphp

@section('title', 'Tagihan '.\App\Support\Tampilan::periode($invoice->periode).' · '.$kontrak->tenant->nama)

@section('content')
    <nav class="breadcrumb" aria-label="Navigasi">
        <a href="{{ route('tagihan.index') }}"><x-icon name="chevron-left" class="icon icon-sm" /> Kembali ke daftar tagihan</a>
    </nav>
    <div class="page-head">
        <div>
            <h1>Tagihan @periode($invoice->periode)</h1>
            <div class="lead" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:8px;">
                <strong style="color:var(--text);">{{ $kontrak->tenant->nama }}</strong>
                <x-hunian :properti="$kontrak->room->property->nama" :kamar="$kontrak->room->nomor" :showKategori="true" />
            </div>
        </div>
        <div>@include('web.partials.status-tagihan', ['invoice' => $invoice])</div>
    </div>

    <div class="grid grid-2">
        <section class="card" aria-labelledby="judul-rincian">
            <div class="card-head">
                <div>
                    <h2 id="judul-rincian">Rincian tagihan</h2>
                    <p>Detail penghuni, lokasi kamar, dan perhitungan biaya</p>
                </div>
            </div>
            <div class="card-body">
                <dl class="summary">
                    <div class="summary-row"><dt>Penyewa</dt><dd>{{ $kontrak->tenant->nama }}</dd></div>
                    <div class="summary-row">
                        <dt>Kos &amp; kamar</dt>
                        <dd>{{ $kontrak->room->property->nama }} · Kamar {{ $kontrak->room->nomor }}</dd>
                    </div>
                    <div class="summary-row"><dt>Bulan tagihan</dt><dd>@periode($invoice->periode)</dd></div>
                    <div class="summary-row"><dt>Tanggal terbit</dt><dd>@tanggal($invoice->tanggal_terbit)</dd></div>
                    <div class="summary-row"><dt>Jatuh tempo</dt><dd>@tanggal($invoice->jatuh_tempo)</dd></div>
                    <div class="summary-row">
                        <dt>Sewa kamar{{ $invoice->prorata ? ' (prorata)' : '' }}</dt>
                        <dd>@rupiah($invoice->jumlah)</dd>
                    </div>

                    @if ($lunas && $invoice->payment)
                        <div class="summary-row">
                            <dt>Denda keterlambatan</dt>
                            <dd>{{ $invoice->payment->persen_denda }}% · @rupiah($invoice->payment->denda)</dd>
                        </div>
                        <div class="summary-row summary-total"><dt>Total dibayar</dt><dd>@rupiah($invoice->payment->total)</dd></div>
                    @elseif ($rincianHariIni)
                        <div class="summary-row">
                            <dt>Denda jika dibayar hari ini</dt>
                            <dd class="{{ $rincianHariIni['denda'] > 0 ? 'text-danger' : '' }}">
                                {{ $rincianHariIni['persen_denda'] }}% · @rupiah($rincianHariIni['denda'])
                            </dd>
                        </div>
                        <div class="summary-row summary-total"><dt>Total hari ini</dt><dd>@rupiah($rincianHariIni['total'])</dd></div>
                    @endif
                </dl>

                @if ($invoice->prorata)
                    <p class="note gap-top">
                        <x-icon name="info" class="icon icon-sm" />
                        <span>Bulan pertama dihitung sesuai tanggal masuk (@tanggal($kontrak->tanggal_mulai)) dari harga @rupiah($kontrak->harga_bulanan) per bulan.</span>
                    </p>
                @endif
            </div>
        </section>

        @if ($lunas && $invoice->payment)
            <section class="card" aria-labelledby="judul-lunas">
                <div class="card-head"><h2 id="judul-lunas">Pembayaran</h2></div>
                <div class="card-body empty">
                    <span class="empty-icon" aria-hidden="true"><x-icon name="check-circle" /></span>
                    <h3>Tagihan sudah lunas</h3>
                    <p>Dibayar @tanggal($invoice->payment->tanggal_bayar) melalui {{ ucfirst(strtolower($invoice->payment->metode)) }}.</p>
                </div>
            </section>
        @else
            <section class="card" aria-labelledby="judul-bayar">
                <div class="card-head">
                    <div>
                        <h2 id="judul-bayar">Catat pembayaran</h2>
                        <p>Denda keterlambatan dihitung otomatis oleh sistem</p>
                    </div>
                </div>
                <div class="card-body">
                    <form class="form" method="POST" action="{{ route('tagihan.bayar', $invoice) }}"
                          data-denda-form
                          data-jatuh-tempo="{{ $invoice->jatuh_tempo->toDateString() }}"
                          data-jumlah="{{ $invoice->jumlah }}"
                          novalidate>
                        @csrf
                        <div class="field">
                            <label for="tanggal_bayar">Tanggal bayar</label>
                            <input id="tanggal_bayar" name="tanggal_bayar" type="date" value="{{ old('tanggal_bayar', now()->toDateString()) }}" required
                                   @error('tanggal_bayar') class="is-invalid" aria-invalid="true" aria-describedby="tanggal_bayar-error" @enderror>
                            <x-field-error name="tanggal_bayar" />
                        </div>

                        <fieldset class="choice-group">
                            <legend>Metode pembayaran</legend>
                            @foreach ($metode as $m)
                                <label class="choice">
                                    <input type="radio" name="metode" value="{{ $m }}" @checked(old('metode', 'TRANSFER') === $m)>
                                    <span>{{ $m === 'QRIS' ? 'QRIS' : ucfirst(strtolower($m)) }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                        <x-field-error name="metode" />

                        <div class="calc-preview" data-denda-preview hidden aria-live="polite">
                            <span class="calc-preview-title" data-denda-title>Estimasi total bayar</span>
                            <span class="calc-preview-amount" data-denda-amount>-</span>
                            <span class="calc-preview-note" data-denda-note></span>
                        </div>

                        <p class="note">
                            <x-icon name="info" class="icon icon-sm" />
                            <span>Telat bayar dikenai denda 2% per minggu dari jumlah sewa, paling banyak 10%. Nominalnya dihitung dari tanggal bayar yang kamu isi.</span>
                        </p>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan pembayaran</button>
                            @include('web.partials.tombol-wa', [
                                'telepon' => $kontrak->tenant->telepon,
                                'nama' => $kontrak->tenant->nama,
                                'properti' => $kontrak->room->property->nama,
                                'kamar' => $kontrak->room->nomor,
                                'periode' => $invoice->periode,
                                'total' => $rincianHariIni['total'] ?? $invoice->jumlah,
                                'persen' => $rincianHariIni['persen_denda'] ?? 0,
                            ])
                        </div>
                    </form>
                </div>
            </section>
        @endif
    </div>
@endsection
