@extends('layouts.app')
@use('App\Support\Tampilan')

@section('title', 'Kontrak sewa')

@section('content')
    <div class="page-head">
        <div>
            <h1>Kontrak sewa</h1>
            <p class="lead">Satu kamar hanya bisa punya satu kontrak aktif. Akhiri kontrak lama sebelum menyewakan kamar ke penghuni baru.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-primary" href="{{ route('kontrak.create') }}"><x-icon name="key" /> Sewakan kamar</a>
        </div>
    </div>

    <div class="filter-card">
        <div class="toolbar toolbar-inline">
            <nav class="tabs mb-0" aria-label="Filter status kontrak">
                <a class="tab" href="{{ route('kontrak.index', array_filter(['status' => 'aktif', 'properti' => $propertiId])) }}" @if ($status === 'aktif') aria-current="page" @endif>
                    Aktif <span class="tab-count">{{ $jumlah['aktif'] }}</span>
                </a>
                <a class="tab" href="{{ route('kontrak.index', array_filter(['status' => 'selesai', 'properti' => $propertiId])) }}" @if ($status === 'selesai') aria-current="page" @endif>
                    Selesai <span class="tab-count">{{ $jumlah['selesai'] }}</span>
                </a>
                <a class="tab" href="{{ route('kontrak.index', array_filter(['status' => 'semua', 'properti' => $propertiId])) }}" @if ($status === 'semua') aria-current="page" @endif>
                    Semua <span class="tab-count">{{ $jumlah['aktif'] + $jumlah['selesai'] }}</span>
                </a>
            </nav>

            @if ($daftarProperti->count() > 1)
                <form method="GET" action="{{ route('kontrak.index') }}" class="form-actions">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <div class="field">
                        <label for="filter-properti-kontrak" class="sr-only">Filter properti kos</label>
                        <select id="filter-properti-kontrak" name="properti" data-auto-submit>
                            <option value="">Semua properti kos</option>
                            @foreach ($daftarProperti as $p)
                                <option value="{{ $p->id }}" @selected($propertiId === $p->id)>{{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm">Tampilkan</button>
                </form>
            @endif
        </div>
    </div>

    <section class="card" aria-label="Daftar kontrak">
        @if ($contracts->isEmpty())
            <div class="empty">
                <span class="empty-icon" aria-hidden="true"><x-icon name="file" /></span>
                <h3>{{ $status === 'selesai' ? 'Belum ada kontrak yang selesai' : 'Belum ada kontrak sewa' }}</h3>
                @if ($status !== 'selesai')
                    <p>Sewakan kamar kosong ke penyewa untuk membuat kontrak pertama.</p>
                    <a class="btn btn-primary" href="{{ route('kontrak.create') }}"><x-icon name="key" /> Sewakan kamar</a>
                @endif
            </div>
        @else
            <ul class="list">
                @foreach ($contracts as $kontrak)
                    @php($aktif = $kontrak->status === \App\Models\Contract::STATUS_AKTIF)
                    <li class="list-item">
                        <span class="door-plate" aria-hidden="true">{{ $kontrak->room->nomor }}</span>
                        <div class="grow">
                            <div class="title-row">
                                <p class="title">{{ $kontrak->tenant->nama }}</p>
                                <span class="amount">@rupiah($kontrak->harga_bulanan) <small class="muted">/ bulan</small></span>
                            </div>
                            <div class="meta">
                                <x-hunian :properti="$kontrak->room->property->nama" :kamar="$kontrak->room->nomor" :showKategori="true" />
                            </div>
                            <div class="meta">
                                <span>Mulai @tanggal($kontrak->tanggal_mulai)</span>
                                @if ($kontrak->tanggal_selesai)
                                    <span>· selesai @tanggal($kontrak->tanggal_selesai)</span>
                                @endif
                                <span class="badge {{ $aktif ? 'badge-primary' : 'badge-neutral' }}">{{ $aktif ? 'Aktif' : 'Selesai' }}</span>
                            </div>
                        </div>
                        <div class="row-actions">
                            <a class="btn btn-secondary btn-sm" href="{{ route('tagihan.index', ['contract_id' => $kontrak->id]) }}">
                                <x-icon name="receipt" class="icon icon-xs" /> Tagihan
                            </a>
                            @if ($aktif)
                                <form method="POST" action="{{ route('kontrak.end', $kontrak) }}" class="inline-form"
                                      data-confirm-title="Akhiri kontrak sewa?"
                                      data-confirm-button="Ya, akhiri sewa"
                                      data-confirm="{{ 'Akhiri sewa '.$kontrak->tenant->nama.' di '.$kontrak->room->property->nama.' · Kamar '.$kontrak->room->nomor.' hari ini? Kamar akan kembali tersedia.' }}">
                                    @csrf
                                    <input type="hidden" name="tanggal_selesai" value="{{ now()->toDateString() }}">
                                    <button type="submit" class="btn btn-danger-ghost btn-sm"><x-icon name="log-out" class="icon icon-sm" /> Akhiri sewa</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
