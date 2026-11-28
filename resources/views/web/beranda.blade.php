@extends('layouts.app')
@use('App\Support\Tampilan')

@section('title', 'Beranda')

@section('content')
    <section class="hero-card">
        <div>
            <span class="hero-date">
                <x-icon name="calendar" class="icon icon-xs" />
                {{ now()->locale('id')->translatedFormat('l, j F Y') }}
            </span>
            <h1>{{ Tampilan::sapaan() }}, selamat datang di KosanHub</h1>
            <p class="lead">Pantau hunian tiap kos, status kontrak, dan tagihan bulanan dalam satu tempat.</p>
        </div>

        <div class="quick-actions">
            <form method="POST" action="{{ route('tagihan.terbitkan') }}" class="inline-form">
                @csrf
                <input type="hidden" name="periode" value="{{ $periodeIni }}">
                <button type="submit" class="btn btn-primary">
                    <x-icon name="send" /> Terbitkan tagihan @periode($periodeIni)
                </button>
            </form>
            <a class="btn btn-secondary" href="{{ route('kontrak.create') }}"><x-icon name="key" /> Sewakan kamar</a>
            <a class="btn btn-secondary" href="{{ route('tagihan.index', ['status' => 'belum']) }}"><x-icon name="wallet" /> Catat pembayaran</a>
        </div>
    </section>

    @if ($tagihanBulanIniBelumTerbit)
        <div class="alert alert-info" role="status">
            <x-icon name="info" />
            <div class="alert-body">
                <strong>Tagihan @periode($periodeIni) belum diterbitkan.</strong>
                <p>Tekan "Terbitkan tagihan" di atas supaya setiap penyewa aktif mendapat tagihan bulan ini.</p>
            </div>
        </div>
    @endif

    <section class="stats stats-4" aria-label="Ringkasan">
        <a class="card stat" href="{{ route('kamar.index') }}">
            <div class="stat-top">
                <span class="stat-label">Kamar terisi</span>
                <span class="stat-icon" aria-hidden="true"><x-icon name="door" class="icon icon-sm" /></span>
            </div>
            <p class="stat-value">{{ $stat['kamar_terisi'] }} <span class="muted">/ {{ $stat['kamar'] }}</span></p>
            <div class="meter" role="img" aria-label="{{ $stat['kamar_terisi'] }} dari {{ $stat['kamar'] }} kamar terisi">
                <span style="width: {{ $stat['kamar'] > 0 ? round($stat['kamar_terisi'] / $stat['kamar'] * 100) : 0 }}%"></span>
            </div>
            <p class="stat-note">{{ max(0, $stat['kamar'] - $stat['kamar_terisi']) }} kamar siap disewakan · {{ $stat['properti'] }} properti</p>
        </a>

        <a class="card stat" href="{{ route('tagihan.index', ['status' => 'belum']) }}">
            <div class="stat-top">
                <span class="stat-label">Belum dibayar</span>
                <span class="stat-icon" aria-hidden="true"><x-icon name="receipt" class="icon icon-sm" /></span>
            </div>
            <p class="stat-value">{{ $stat['belum_lunas'] }} <span class="muted">tagihan</span></p>
            <p class="stat-note">Senilai @rupiah($stat['belum_lunas_total'])</p>
        </a>

        <a class="card stat {{ $stat['tunggakan'] > 0 ? 'stat-alert' : '' }}" href="{{ route('tunggakan') }}">
            <div class="stat-top">
                <span class="stat-label">Tunggakan</span>
                <span class="stat-icon" aria-hidden="true">
                    <x-icon name="{{ $stat['tunggakan'] > 0 ? 'alert' : 'shield-check' }}" class="icon icon-sm" />
                </span>
            </div>
            <p class="stat-value">@rupiah($stat['tunggakan_total'])</p>
            <p class="stat-note">{{ $stat['tunggakan'] }} tagihan lewat jatuh tempo, termasuk denda</p>
        </a>

        <a class="card stat" href="{{ route('tagihan.index', ['status' => 'lunas']) }}">
            <div class="stat-top">
                <span class="stat-label">Pemasukan bulan ini</span>
                <span class="stat-icon" aria-hidden="true"><x-icon name="wallet" class="icon icon-sm" /></span>
            </div>
            <p class="stat-value">@rupiah($stat['pemasukan_bulan_ini'])</p>
            <p class="stat-note">Dari pembayaran yang sudah dicatat</p>
        </a>
    </section>

    <div class="stack">
        @if ($propertiRingkas->isNotEmpty())
            <section class="card" aria-labelledby="judul-hunian-kos">
                <div class="card-head">
                    <div>
                        <h2 id="judul-hunian-kos">Ringkasan hunian per kos</h2>
                        <p>Pastikan setiap penyewa menempati kos dan kamar yang sesuai</p>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="{{ route('kamar.index') }}">Kelola denah kamar <x-icon name="arrow-right" class="icon icon-sm" /></a>
                </div>
                <div class="property-overview-grid">
                    @foreach ($propertiRingkas as $properti)
                        @php
                            $jumlahKamar = $properti->rooms->count();
                            $jumlahTerisi = $properti->rooms->whereNotNull('activeContract')->count();
                            $persen = $jumlahKamar > 0 ? round($jumlahTerisi / $jumlahKamar * 100) : 0;
                        @endphp
                        <div class="property-mini">
                            <div class="property-mini-head">
                                <div>
                                    <div class="property-mini-title">
                                        <h3>{{ $properti->nama }}</h3>
                                        <x-kategori-kos :nama="$properti->nama" />
                                    </div>
                                    <p class="property-mini-sub">{{ $properti->alamat }} · Pemilik: {{ $properti->nama_pemilik }}</p>
                                </div>
                                <span class="badge badge-plain {{ $jumlahTerisi === $jumlahKamar && $jumlahKamar > 0 ? 'badge-success' : 'badge-primary' }}">
                                    {{ $jumlahTerisi }}/{{ $jumlahKamar }} terisi
                                </span>
                            </div>

                            <div class="meter mt-0" role="img" aria-label="{{ $jumlahTerisi }} dari {{ $jumlahKamar }} kamar terisi di {{ $properti->nama }}">
                                <span style="width: {{ $persen }}%"></span>
                            </div>

                            <ul class="occupant-pills" role="list">
                                @forelse ($properti->rooms as $room)
                                    @php($kontrak = $room->activeContract)
                                    <li class="occupant-pill {{ $kontrak ? '' : 'occupant-pill-vacant' }}">
                                        <span class="occupant-door">{{ $room->nomor }}</span>
                                        <span>{{ $kontrak ? $kontrak->tenant->nama : 'Kosong' }}</span>
                                    </li>
                                @empty
                                    <li class="muted">Belum ada kamar terdaftar.</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid grid-2">
            <section class="card" aria-labelledby="judul-tagih">
                <div class="card-head">
                    <div>
                        <h2 id="judul-tagih">Perlu ditagih</h2>
                        <p>Tagihan melewati jatuh tempo</p>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="{{ route('tunggakan') }}">Lihat semua <x-icon name="arrow-right" class="icon icon-sm" /></a>
                </div>
                @if ($tunggakan->isEmpty())
                    <div class="empty">
                        <span class="empty-icon" aria-hidden="true"><x-icon name="check-circle" /></span>
                        <h3>Semua penyewa tertib membayar</h3>
                        <p>Tidak ada tagihan yang lewat jatuh tempo.</p>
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
                                        <x-hunian :properti="$t['properti']" :kamar="$t['kamar']" />
                                        <span>@periode($t['periode'])</span>
                                    </div>
                                    <p class="meta text-danger">Telat {{ $t['hari_telat'] }} hari · denda {{ $t['persen_denda'] }}%</p>
                                </div>
                                <div class="row-actions">
                                    <a class="btn btn-secondary btn-sm" href="{{ route('tagihan.show', $t['invoice_id']) }}">Catat bayar</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card" aria-labelledby="judul-kosong">
                <div class="card-head">
                    <div>
                        <h2 id="judul-kosong">Kamar kosong</h2>
                        <p>Unit yang siap langsung disewakan</p>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="{{ route('kamar.index', ['status' => 'kosong']) }}">Semua kamar <x-icon name="arrow-right" class="icon icon-sm" /></a>
                </div>
                @if ($kamarKosong->isEmpty())
                    <div class="empty">
                        <span class="empty-icon" aria-hidden="true"><x-icon name="check-circle" /></span>
                        <h3>Semua kamar terisi</h3>
                        <p>Tambahkan kamar baru bila ingin menerima penyewa lagi.</p>
                    </div>
                @else
                    <ul class="list">
                        @foreach ($kamarKosong as $room)
                            <li class="list-item">
                                <span class="door-plate" aria-hidden="true">{{ $room->nomor }}</span>
                                <div class="grow">
                                    <div class="meta">
                                        <x-hunian :properti="$room->property->nama" :kamar="$room->nomor" />
                                    </div>
                                    <p class="meta">@rupiah($room->harga_bulanan) / bulan</p>
                                </div>
                                <a class="btn btn-primary btn-sm" href="{{ route('kontrak.create', ['room_id' => $room->id]) }}">Sewakan</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="card" aria-labelledby="judul-proses">
            <div class="card-head">
                <div>
                    <h2 id="judul-proses">Penerbitan tagihan terakhir</h2>
                    <p>Tagihan dibuat otomatis oleh worker di latar belakang</p>
                </div>
                <a class="btn btn-ghost btn-sm" href="{{ route('tagihan.index') }}">Daftar tagihan <x-icon name="arrow-right" class="icon icon-sm" /></a>
            </div>
            @if ($runTerakhir->isEmpty())
                <div class="empty">
                    <span class="empty-icon" aria-hidden="true"><x-icon name="receipt" /></span>
                    <h3>Belum pernah menerbitkan tagihan</h3>
                    <p>Tekan "Terbitkan tagihan" di atas untuk membuat tagihan bulan ini.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th scope="col">Bulan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="num">Diterbitkan</th>
                            <th scope="col" class="num hide-sm">Dilewati</th>
                            <th scope="col" class="hide-sm">Waktu</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($runTerakhir as $run)
                            <tr>
                                <td class="cell-main"><a href="{{ route('tagihan.proses', $run) }}">@periode($run->periode)</a></td>
                                <td>@include('web.partials.status-proses', ['run' => $run])</td>
                                <td class="num">{{ $run->jumlah_dibuat }}</td>
                                <td class="num hide-sm">{{ $run->jumlah_dilewati }}</td>
                                <td class="hide-sm cell-sub">{{ $run->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <p class="footer-note">KosanHub · versi {{ config('app.version') }}</p>
@endsection
