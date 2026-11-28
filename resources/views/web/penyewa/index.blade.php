@extends('layouts.app')
@use('App\Support\Tampilan')

@section('title', 'Penyewa')

@section('content')
    <div class="page-head">
        <div>
            <h1>Penyewa</h1>
            <p class="lead">Daftar penghuni kos beserta properti dan nomor kamar yang sedang ditempati.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('kontrak.create') }}"><x-icon name="key" /> Sewakan kamar</a>
            <a class="btn btn-primary" href="{{ route('penyewa.create') }}"><x-icon name="user-plus" /> Tambah penyewa</a>
        </div>
    </div>

    <section class="stats stats-3" aria-label="Ringkasan penyewa">
        <div class="card stat">
            <div class="stat-top">
                <span class="stat-label">Total penyewa</span>
                <span class="stat-icon" aria-hidden="true"><x-icon name="users" class="icon icon-sm" /></span>
            </div>
            <p class="stat-value">{{ $ringkasan['total'] }}</p>
            <p class="stat-note">Terdaftar di KosanHub</p>
        </div>
        <div class="card stat">
            <div class="stat-top">
                <span class="stat-label">Sedang menyewa</span>
                <span class="stat-icon" aria-hidden="true"><x-icon name="door" class="icon icon-sm" /></span>
            </div>
            <p class="stat-value">{{ $ringkasan['menyewa'] }}</p>
            <p class="stat-note">Memiliki kontrak aktif</p>
        </div>
        <div class="card stat">
            <div class="stat-top">
                <span class="stat-label">Belum menyewa</span>
                <span class="stat-icon" aria-hidden="true"><x-icon name="user-plus" class="icon icon-sm" /></span>
            </div>
            <p class="stat-value">{{ $ringkasan['belum'] }}</p>
            <p class="stat-note">Siap ditempatkan ke kamar kosong</p>
        </div>
    </section>

    <div class="filter-card">
        @if ($daftarProperti->isNotEmpty())
            <nav class="tabs" aria-label="Filter penempatan kos">
                <a class="tab" href="{{ route('penyewa.index', array_filter(['cari' => $cari])) }}" @if ($propertiFilter === '') aria-current="page" @endif>
                    Semua
                </a>
                @foreach ($daftarProperti as $properti)
                    <a class="tab" href="{{ route('penyewa.index', array_filter(['properti' => $properti->id, 'cari' => $cari])) }}"
                       @if ($propertiFilter === (string) $properti->id) aria-current="page" @endif>
                        {{ $properti->nama }}
                    </a>
                @endforeach
                <a class="tab" href="{{ route('penyewa.index', array_filter(['properti' => 'belum', 'cari' => $cari])) }}"
                   @if ($propertiFilter === 'belum') aria-current="page" @endif>
                    Belum menyewa
                </a>
            </nav>
        @endif

        <form class="toolbar toolbar-inline" method="GET" action="{{ route('penyewa.index') }}" role="search">
            @if ($propertiFilter !== '')
                <input type="hidden" name="properti" value="{{ $propertiFilter }}">
            @endif
            <div class="field field-grow">
                <label for="cari" class="sr-only">Cari penyewa</label>
                <div class="search-input">
                    <x-icon name="search" class="icon icon-sm" />
                    <input id="cari" name="cari" type="text" value="{{ $cari }}" placeholder="Cari nama penyewa, nomor HP, nama kos, atau nomor kamar…">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-secondary">Cari</button>
                @if ($cari !== '' || $propertiFilter !== '')
                    <a class="btn btn-ghost" href="{{ route('penyewa.index') }}">Reset filter</a>
                @endif
            </div>
        </form>
    </div>

    <section class="card" aria-label="Daftar penyewa">
        @if ($tenants->isEmpty())
            <div class="empty">
                <span class="empty-icon" aria-hidden="true"><x-icon name="users" /></span>
                @if ($cari !== '' || $propertiFilter !== '')
                    <h3>Tidak ada penyewa yang cocok</h3>
                    <p>Coba ubah filter kos atau gunakan kata kunci lain, misalnya sebagian nama, nomor HP, atau nomor kamar.</p>
                    <a class="btn btn-secondary" href="{{ route('penyewa.index') }}">Tampilkan semua penyewa</a>
                @else
                    <h3>Belum ada penyewa</h3>
                    <p>Tambahkan data penyewa sebelum menyewakan kamar.</p>
                    <a class="btn btn-primary" href="{{ route('penyewa.create') }}"><x-icon name="user-plus" /> Tambah penyewa</a>
                @endif
            </div>
        @else
            <ul class="list">
                @foreach ($tenants as $tenant)
                    @php($kontrakPertama = $tenant->contracts->first())
                    <li class="list-item">
                        <span class="avatar" aria-hidden="true">{{ Tampilan::inisial($tenant->nama) }}</span>
                        <div class="grow">
                            <p class="title">{{ $tenant->nama }}</p>
                            <div class="meta">
                                <span><x-icon name="phone" class="icon icon-xs" /> <a href="tel:{{ $tenant->telepon }}">{{ $tenant->telepon }}</a></span>
                                @if ($tenant->email)
                                    <span><x-icon name="mail" class="icon icon-xs" /> {{ $tenant->email }}</span>
                                @endif
                            </div>
                            <div class="meta">
                                @forelse ($tenant->contracts as $kontrak)
                                    <x-hunian :properti="$kontrak->room->property->nama" :kamar="$kontrak->room->nomor" :showKategori="true" />
                                    <span>@rupiah($kontrak->harga_bulanan) / bulan · masuk @tanggal($kontrak->tanggal_mulai)</span>
                                @empty
                                    <span class="badge badge-neutral">Belum menyewa</span>
                                @endforelse
                            </div>
                        </div>
                        <div class="row-actions">
                            @if ($kontrakPertama)
                                <a class="btn btn-secondary btn-sm" href="{{ route('tagihan.index', ['contract_id' => $kontrakPertama->id]) }}">
                                    <x-icon name="receipt" class="icon icon-xs" /> Tagihan
                                </a>
                            @else
                                <a class="btn btn-primary btn-sm" href="{{ route('kontrak.create', ['tenant_id' => $tenant->id]) }}">
                                    <x-icon name="key" class="icon icon-xs" /> Sewakan kamar
                                </a>
                            @endif
                            <a class="btn btn-ghost btn-sm" href="{{ route('penyewa.edit', $tenant) }}" aria-label="Ubah data {{ $tenant->nama }}">
                                <x-icon name="pencil" class="icon icon-sm" /> Ubah
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
