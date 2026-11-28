@extends('layouts.app')

@php($ubah = $tenant->exists)
@section('title', $ubah ? "Ubah {$tenant->nama}" : 'Tambah penyewa')

@section('content')
    <nav class="breadcrumb" aria-label="Navigasi">
        <a href="{{ route('penyewa.index') }}"><x-icon name="chevron-left" class="icon icon-sm" /> Kembali ke daftar penyewa</a>
    </nav>
    <div class="page-head">
        <div>
            <h1>{{ $ubah ? "Ubah data {$tenant->nama}" : 'Tambah penyewa' }}</h1>
            <p class="lead">Nomor HP dipakai untuk mengirim pengingat tagihan lewat WhatsApp.</p>
        </div>
    </div>

    <div class="card card-body">
        <form class="form" method="POST" action="{{ $ubah ? route('penyewa.update', $tenant) : route('penyewa.store') }}" novalidate>
            @csrf
            @if ($ubah)
                @method('PUT')
            @endif

            <div class="field">
                <label for="nama">Nama lengkap</label>
                <input id="nama" name="nama" type="text" value="{{ old('nama', $tenant->nama) }}" autocomplete="name" required
                       @error('nama') class="is-invalid" aria-invalid="true" aria-describedby="nama-error" @enderror>
                <x-field-error name="nama" />
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="telepon">Nomor HP / WhatsApp</label>
                    <input id="telepon" name="telepon" type="tel" inputmode="tel" value="{{ old('telepon', $tenant->telepon) }}" placeholder="08xxxxxxxxxx" autocomplete="tel" required
                           @error('telepon') class="is-invalid" aria-invalid="true" aria-describedby="telepon-error" @enderror>
                    <x-field-error name="telepon" />
                </div>
                <div class="field">
                    <label for="email">Email <span class="muted">(opsional)</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email', $tenant->email) }}" autocomplete="email"
                           @error('email') class="is-invalid" aria-invalid="true" aria-describedby="email-error" @enderror>
                    <x-field-error name="email" />
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan</button>
                <a class="btn btn-secondary" href="{{ route('penyewa.index') }}">Batal</a>
            </div>
        </form>
    </div>

    @if ($ubah)
        <section class="card card-body danger-zone gap-top" aria-labelledby="hapus-penyewa">
            <h2 id="hapus-penyewa">Hapus penyewa</h2>
            <p class="muted danger-note">Penyewa yang punya riwayat kontrak sewa tidak bisa dihapus.</p>
            <form method="POST" action="{{ route('penyewa.destroy', $tenant) }}"
                  data-confirm-title="Hapus data penyewa?"
                  data-confirm-button="Ya, hapus penyewa"
                  data-confirm="{{ 'Hapus '.$tenant->nama.' dari daftar penyewa?' }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-ghost"><x-icon name="trash" /> Hapus {{ $tenant->nama }}</button>
            </form>
        </section>
    @endif
@endsection
