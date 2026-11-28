@extends('layouts.app')

@section('title', 'Sewakan kamar')

@section('content')
    <nav class="breadcrumb" aria-label="Navigasi">
        <a href="{{ route('kontrak.index') }}"><x-icon name="chevron-left" class="icon icon-sm" /> Kembali ke kontrak sewa</a>
    </nav>
    <div class="page-head">
        <div>
            <h1>Sewakan kamar</h1>
            <p class="lead">Pilih kamar kosong sesuai properti kos dan penyewanya, lalu tentukan tanggal masuk.</p>
        </div>
    </div>

    @if ($kamarKosong->isEmpty())
        <div class="card empty">
            <span class="empty-icon" aria-hidden="true"><x-icon name="door" /></span>
            <h3>Semua kamar sudah terisi</h3>
            <p>Tambahkan kamar baru, atau akhiri kontrak yang sudah selesai agar kamarnya tersedia lagi.</p>
            <a class="btn btn-primary" href="{{ route('kamar.index') }}">Lihat daftar kamar</a>
        </div>
    @elseif ($tenants->isEmpty())
        <div class="card empty">
            <span class="empty-icon" aria-hidden="true"><x-icon name="users" /></span>
            <h3>Belum ada data penyewa</h3>
            <p>Tambahkan penyewa terlebih dahulu, lalu kembali ke halaman ini.</p>
            <a class="btn btn-primary" href="{{ route('penyewa.create') }}"><x-icon name="user-plus" /> Tambah penyewa</a>
        </div>
    @else
        <div class="card card-body">
            <form class="form" method="POST" action="{{ route('kontrak.store') }}" data-prorata-form novalidate>
                @csrf

                <div class="field">
                    <label for="room_id">Kamar &amp; properti kos</label>
                    <select id="room_id" name="room_id" required
                            @error('room_id') class="is-invalid" aria-invalid="true" aria-describedby="room_id-error" @enderror>
                        <option value="">Pilih kamar kosong</option>
                        @foreach ($kamarKosong as $namaProperti => $rooms)
                            <optgroup label="{{ $namaProperti }}">
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}"
                                            data-harga="{{ $room->harga_bulanan }}"
                                            data-properti="{{ $namaProperti }}"
                                            data-kamar="{{ $room->nomor }}"
                                            @selected(old('room_id', $roomId) == $room->id)>
                                        {{ $namaProperti }} · Kamar {{ $room->nomor }} — @rupiah($room->harga_bulanan) / bulan
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <p class="hint">Pastikan nama kos (Putra/Putri) sesuai dengan penyewa yang dipilih.</p>
                    <x-field-error name="room_id" />
                </div>

                <div class="field">
                    <label for="tenant_id">Penyewa</label>
                    <select id="tenant_id" name="tenant_id" required aria-describedby="tenant_id-hint"
                            @error('tenant_id') class="is-invalid" aria-invalid="true" @enderror>
                        <option value="">Pilih penyewa</option>
                        @foreach ($tenants as $tenant)
                            <option value="{{ $tenant->id }}" @selected(old('tenant_id', $tenantId) == $tenant->id)>
                                {{ $tenant->nama }}@if ($tenant->contracts->isNotEmpty()) (sudah menyewa {{ $tenant->contracts->map(fn ($c) => $c->room->property->nama.' · Kamar '.$c->room->nomor)->implode(', ') }})@endif
                            </option>
                        @endforeach
                    </select>
                    <p class="hint" id="tenant_id-hint">Penyewa baru? <a href="{{ route('penyewa.create') }}">Tambahkan datanya dulu</a>.</p>
                    <x-field-error name="tenant_id" />
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="tanggal_mulai">Tanggal masuk</label>
                        <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', now()->toDateString()) }}" required
                               @error('tanggal_mulai') class="is-invalid" aria-invalid="true" aria-describedby="tanggal_mulai-error" @enderror>
                        <x-field-error name="tanggal_mulai" />
                    </div>
                    <div class="field">
                        <label for="harga_bulanan">Harga khusus <span class="muted">(opsional)</span></label>
                        <div class="input-prefix">
                            <span aria-hidden="true">Rp</span>
                            <input id="harga_bulanan" name="harga_bulanan" type="number" inputmode="numeric" min="1" step="1000"
                                   value="{{ old('harga_bulanan') }}" aria-describedby="harga-hint"
                                   @error('harga_bulanan') class="is-invalid" aria-invalid="true" @enderror>
                        </div>
                        <p class="hint" id="harga-hint">Kosongkan untuk memakai harga standar kamar.</p>
                        <x-field-error name="harga_bulanan" />
                    </div>
                </div>

                <div class="calc-preview" data-prorata-preview hidden aria-live="polite">
                    <span class="calc-preview-title">Perkiraan tagihan bulan pertama</span>
                    <span class="calc-preview-amount" data-prorata-amount>-</span>
                    <span class="calc-preview-note" data-prorata-note></span>
                </div>

                <p class="note">
                    <x-icon name="info" class="icon icon-sm" />
                    <span>Tagihan bulan pertama dihitung sesuai tanggal masuk. Contoh: harga Rp1.200.000 dan masuk 21 November, maka tagihan November = 10/30 × Rp1.200.000 = Rp400.000.</span>
                </p>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><x-icon name="check" /> Mulai sewa</button>
                    <a class="btn btn-secondary" href="{{ route('kontrak.index') }}">Batal</a>
                </div>
            </form>
        </div>
    @endif
@endsection
