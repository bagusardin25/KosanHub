@extends('layouts.app')
@use('App\Support\Tampilan')

@section('title', 'Kamar & Kos')

@section('content')
    <div class="page-head">
        <div>
            <h1>Kamar &amp; Properti Kos</h1>
            <p class="lead">Denah seluruh properti kos beserta penghuni tiap kamar. Kamar bergaris putus-putus berarti masih kosong.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('kontrak.create') }}"><x-icon name="key" /> Sewakan kamar</a>
            <a class="btn btn-primary" href="{{ route('properti.create') }}"><x-icon name="building" /> Tambah properti</a>
        </div>
    </div>

    @if ($ringkasan['properti'] > 0)
        <section class="stats stats-4" aria-label="Ringkasan kamar">
            <div class="card stat">
                <div class="stat-top">
                    <span class="stat-label">Properti kos</span>
                    <span class="stat-icon" aria-hidden="true"><x-icon name="building" class="icon icon-sm" /></span>
                </div>
                <p class="stat-value">{{ $ringkasan['properti'] }}</p>
                <p class="stat-note">Lokasi aktif dikelola</p>
            </div>
            <div class="card stat">
                <div class="stat-top">
                    <span class="stat-label">Total kamar</span>
                    <span class="stat-icon" aria-hidden="true"><x-icon name="layers" class="icon icon-sm" /></span>
                </div>
                <p class="stat-value">{{ $ringkasan['kamar'] }}</p>
                <p class="stat-note">Seluruh unit kamar</p>
            </div>
            <div class="card stat">
                <div class="stat-top">
                    <span class="stat-label">Ditempati</span>
                    <span class="stat-icon" aria-hidden="true"><x-icon name="users" class="icon icon-sm" /></span>
                </div>
                <p class="stat-value">{{ $ringkasan['terisi'] }}</p>
                <p class="stat-note">{{ $ringkasan['kamar'] > 0 ? round($ringkasan['terisi'] / $ringkasan['kamar'] * 100) : 0 }}% tingkat hunian</p>
            </div>
            <div class="card stat">
                <div class="stat-top">
                    <span class="stat-label">Kamar kosong</span>
                    <span class="stat-icon" aria-hidden="true"><x-icon name="door" class="icon icon-sm" /></span>
                </div>
                <p class="stat-value">{{ $ringkasan['kosong'] }}</p>
                <p class="stat-note">Siap langsung disewakan</p>
            </div>
        </section>

        <div class="filter-card">
            <div class="toolbar toolbar-inline">
                <nav class="tabs mb-0" aria-label="Filter status kamar">
                    @foreach (['semua' => 'Semua kamar', 'terisi' => 'Ditempati', 'kosong' => 'Kosong'] as $kunci => $label)
                        <a class="tab" href="{{ route('kamar.index', array_filter(['status' => $kunci === 'semua' ? null : $kunci, 'properti' => $propertiId])) }}"
                           @if ($status === $kunci) aria-current="page" @endif>
                            {{ $label }}
                            <span class="tab-count">{{ $kunci === 'semua' ? $ringkasan['kamar'] : ($kunci === 'terisi' ? $ringkasan['terisi'] : $ringkasan['kosong']) }}</span>
                        </a>
                    @endforeach
                </nav>

                @if ($daftarProperti->count() > 1)
                    <form method="GET" action="{{ route('kamar.index') }}" class="form-actions">
                        @if ($status !== 'semua')
                            <input type="hidden" name="status" value="{{ $status }}">
                        @endif
                        <div class="field">
                            <label for="filter-properti" class="sr-only">Filter properti kos</label>
                            <select id="filter-properti" name="properti" data-auto-submit>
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
    @endif

    @forelse ($properties as $property)
        @php
            $totalUnit = $property->rooms->count();
            $terisi = $property->rooms->whereNotNull('activeContract')->count();
            $persen = $totalUnit > 0 ? round($terisi / $totalUnit * 100) : 0;
            $kamarTampil = $property->rooms->filter(function ($room) use ($status) {
                if ($status === 'terisi') {
                    return $room->activeContract !== null;
                }
                if ($status === 'kosong') {
                    return $room->activeContract === null;
                }
                return true;
            });
        @endphp
        <section class="card property" aria-labelledby="properti-{{ $property->id }}">
            <div class="property-head">
                <div>
                    <div class="property-title-row">
                        <h2 id="properti-{{ $property->id }}">{{ $property->nama }}</h2>
                        <x-kategori-kos :nama="$property->nama" />
                    </div>
                    <div class="meta">
                        <span><x-icon name="map-pin" class="icon icon-xs" /> {{ $property->alamat }}</span>
                        <span><x-icon name="users" class="icon icon-xs" /> Pemilik: {{ $property->nama_pemilik }}</span>
                    </div>
                </div>

                <div class="row-actions">
                    <div class="property-occupancy">
                        <div class="property-occupancy-text">
                            <span>{{ $terisi }} dari {{ $totalUnit }} kamar terisi</span>
                            <span>{{ $persen }}%</span>
                        </div>
                        <div class="meter mt-0" role="img" aria-label="{{ $terisi }} dari {{ $totalUnit }} kamar terisi">
                            <span style="width: {{ $persen }}%"></span>
                        </div>
                    </div>
                    <a class="btn btn-secondary btn-sm" href="{{ route('kamar.create', ['property_id' => $property->id]) }}">
                        <x-icon name="plus" class="icon icon-sm" /> Tambah kamar
                    </a>
                    <a class="btn btn-ghost btn-sm" href="{{ route('properti.edit', $property) }}" aria-label="Ubah data {{ $property->nama }}">
                        <x-icon name="pencil" class="icon icon-sm" /> Ubah
                    </a>
                </div>
            </div>

            @if ($property->rooms->isEmpty())
                <div class="empty">
                    <span class="empty-icon" aria-hidden="true"><x-icon name="door" /></span>
                    <h3>Belum ada kamar</h3>
                    <p>Tambahkan kamar pertama untuk {{ $property->nama }}.</p>
                    <a class="btn btn-primary" href="{{ route('kamar.create', ['property_id' => $property->id]) }}"><x-icon name="plus" /> Tambah kamar</a>
                </div>
            @elseif ($kamarTampil->isEmpty())
                <div class="empty">
                    <h3>Tidak ada kamar {{ $status === 'kosong' ? 'kosong' : 'yang ditempati' }} di {{ $property->nama }}</h3>
                    <p>Ubah filter di atas untuk melihat semua unit kamar di properti ini.</p>
                </div>
            @else
                <ul class="rooms list" role="list">
                    @foreach ($kamarTampil as $room)
                        @php($kontrak = $room->activeContract)
                        <li class="room {{ $kontrak ? 'room-occupied' : 'room-vacant' }}">
                            <div class="room-top">
                                <span class="door-plate"><x-icon name="door" class="icon icon-xs" /> {{ $room->nomor }}</span>
                                @if ($kontrak)
                                    <span class="badge badge-primary">Ditempati</span>
                                @else
                                    <span class="badge badge-neutral">Kosong</span>
                                @endif
                            </div>

                            <p class="room-price">@rupiah($room->harga_bulanan) <small>/ bulan</small></p>

                            @if ($kontrak)
                                <div class="room-tenant">
                                    <span class="avatar avatar-sm" aria-hidden="true">{{ Tampilan::inisial($kontrak->tenant->nama) }}</span>
                                    <div class="grow">
                                        <p class="room-tenant-name">{{ $kontrak->tenant->nama }}</p>
                                        <p class="room-tenant-since">Masuk @tanggal($kontrak->tanggal_mulai)</p>
                                    </div>
                                </div>
                            @else
                                <p class="room-vacant-note">Siap disewakan untuk penghuni baru di {{ $property->nama }}.</p>
                            @endif

                            <div class="room-actions">
                                @if ($kontrak)
                                    <a class="btn btn-secondary btn-sm" href="{{ route('tagihan.index', ['contract_id' => $kontrak->id]) }}">
                                        <x-icon name="receipt" class="icon icon-xs" /> Tagihan
                                    </a>
                                @else
                                    <a class="btn btn-primary btn-sm" href="{{ route('kontrak.create', ['room_id' => $room->id]) }}">
                                        <x-icon name="key" class="icon icon-xs" /> Sewakan
                                    </a>
                                @endif
                                <a class="btn btn-ghost btn-sm" href="{{ route('kamar.edit', $room) }}" aria-label="Ubah kamar {{ $room->nomor }}">Ubah</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @empty
        <div class="card empty">
            <span class="empty-icon" aria-hidden="true"><x-icon name="building" /></span>
            <h3>Belum ada properti</h3>
            <p>Mulai dengan menambahkan kos pertamamu, lalu tambahkan kamar-kamarnya.</p>
            <a class="btn btn-primary" href="{{ route('properti.create') }}"><x-icon name="plus" /> Tambah properti</a>
        </div>
    @endforelse
@endsection
