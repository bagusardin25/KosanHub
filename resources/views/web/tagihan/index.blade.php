@extends('layouts.app')

@section('title', 'Tagihan')

@php
    $tabStatus = ['semua' => 'Semua', 'belum' => 'Belum dibayar', 'terlambat' => 'Terlambat', 'lunas' => 'Lunas'];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Tagihan</h1>
            <p class="lead">Terbitkan tagihan bulanan otomatis dan catat pelunasan dari setiap penyewa.</p>
        </div>
    </div>

    <section class="billing-banner" aria-labelledby="judul-terbitkan">
        <form method="POST" action="{{ route('tagihan.terbitkan') }}" class="toolbar toolbar-inline" novalidate>
            @csrf
            <div>
                <h2 id="judul-terbitkan">Terbitkan tagihan bulanan</h2>
                <p class="muted">Semua penyewa aktif mendapat tagihan. Penyewa yang sudah punya tagihan di bulan tersebut otomatis dilewati agar tidak ganda.</p>
            </div>
            <div class="form-actions">
                <div class="field">
                    <label for="periode-terbit">Bulan</label>
                    <input id="periode-terbit" name="periode" type="month" value="{{ old('periode', $periodeIni) }}" required
                           @error('periode') class="is-invalid" aria-invalid="true" aria-describedby="periode-error" @enderror>
                    <x-field-error name="periode" />
                </div>
                <button type="submit" class="btn btn-primary"><x-icon name="send" /> Terbitkan</button>
            </div>
        </form>
    </section>

    <div class="filter-card gap-top">
        <div class="toolbar toolbar-inline">
            <nav class="tabs mb-0" aria-label="Filter status tagihan">
                @foreach ($tabStatus as $kunci => $label)
                    <a class="tab" href="{{ route('tagihan.index', array_filter(['status' => $kunci, 'periode' => $periode, 'properti' => $propertiId, 'contract_id' => request('contract_id')])) }}"
                       @if ($status === $kunci) aria-current="page" @endif>
                        {{ $label }}
                        <span class="tab-count">{{ $jumlahStatus[$kunci] ?? 0 }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('tagihan.index') }}" class="form-actions">
                <input type="hidden" name="status" value="{{ $status }}">
                @if (request('contract_id'))
                    <input type="hidden" name="contract_id" value="{{ request('contract_id') }}">
                @endif
                @if ($daftarProperti->count() > 1 && ! request('contract_id'))
                    <div class="field">
                        <label for="filter-properti-tagihan" class="sr-only">Filter properti kos</label>
                        <select id="filter-properti-tagihan" name="properti" data-auto-submit>
                            <option value="">Semua kos</option>
                            @foreach ($daftarProperti as $p)
                                <option value="{{ $p->id }}" @selected($propertiId === $p->id)>{{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="field">
                    <label for="filter-periode" class="sr-only">Bulan tagihan</label>
                    <select id="filter-periode" name="periode" data-auto-submit>
                        <option value="">Semua bulan</option>
                        @foreach ($daftarPeriode as $p)
                            <option value="{{ $p }}" @selected($periode === $p)>@periode($p)</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">Tampilkan</button>
            </form>
        </div>
    </div>

    @if ($kontrakFilter)
        <div class="alert alert-info" role="status">
            <x-icon name="info" />
            <div class="alert-body">
                Menampilkan tagihan untuk <strong>{{ $kontrakFilter->tenant->nama }}</strong>
                ({{ $kontrakFilter->room->property->nama }} · Kamar {{ $kontrakFilter->room->nomor }}).
                <a href="{{ route('tagihan.index') }}">Tampilkan semua tagihan</a>.
            </div>
        </div>
    @elseif (request('contract_id'))
        <div class="alert alert-info" role="status">
            <x-icon name="info" />
            <div class="alert-body">Menampilkan tagihan untuk satu kontrak saja. <a href="{{ route('tagihan.index') }}">Tampilkan semua tagihan</a>.</div>
        </div>
    @endif

    <section class="card" aria-label="Daftar tagihan">
        @if ($invoices->isEmpty())
            <div class="empty">
                <span class="empty-icon" aria-hidden="true"><x-icon name="receipt" /></span>
                <h3>Tidak ada tagihan di sini</h3>
                <p>Ubah filter di atas, atau terbitkan tagihan untuk bulan ini.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th scope="col">Penyewa &amp; Lokasi Kos</th>
                        <th scope="col" class="hide-sm">Bulan</th>
                        <th scope="col" class="num">Jumlah</th>
                        <th scope="col" class="hide-sm">Jatuh tempo</th>
                        <th scope="col" class="hide-sm">Status</th>
                        <th scope="col"><span class="sr-only">Aksi</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td>
                                <p class="cell-main">{{ $invoice->contract->tenant->nama }}</p>
                                <div class="cell-sub">
                                    <x-hunian :properti="$invoice->contract->room->property->nama" :kamar="$invoice->contract->room->nomor" />
                                </div>
                                <p class="cell-sub show-sm">@periode($invoice->periode)</p>
                                <div class="show-sm">@include('web.partials.status-tagihan', ['invoice' => $invoice])</div>
                            </td>
                            <td class="hide-sm">@periode($invoice->periode)</td>
                            <td class="num">
                                <span class="cell-main">@rupiah($invoice->jumlah)</span>
                                @if ($invoice->prorata)
                                    <p class="cell-sub">prorata</p>
                                @endif
                            </td>
                            <td class="hide-sm">@tanggal($invoice->jatuh_tempo)</td>
                            <td class="hide-sm">@include('web.partials.status-tagihan', ['invoice' => $invoice])</td>
                            <td>
                                <div class="row-actions">
                                    @if ($invoice->status === \App\Models\Invoice::STATUS_LUNAS)
                                        <a class="btn btn-ghost btn-sm" href="{{ route('tagihan.show', $invoice) }}">Lihat</a>
                                    @else
                                        <a class="btn btn-primary btn-sm" href="{{ route('tagihan.show', $invoice) }}">Bayar</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if ($invoices->hasPages())
                <nav class="pager" aria-label="Halaman tagihan">
                    @if ($invoices->previousPageUrl())
                        <a class="btn btn-secondary btn-sm" href="{{ $invoices->previousPageUrl() }}"><x-icon name="chevron-left" class="icon icon-sm" /> Sebelumnya</a>
                    @else
                        <span></span>
                    @endif
                    @if ($invoices->nextPageUrl())
                        <a class="btn btn-secondary btn-sm" href="{{ $invoices->nextPageUrl() }}">Berikutnya <x-icon name="arrow-right" class="icon icon-sm" /></a>
                    @endif
                </nav>
            @endif
        @endif
    </section>
@endsection
