@extends('layouts.app')

@php($ubah = $property->exists)
@section('title', $ubah ? "Ubah {$property->nama}" : 'Tambah properti')

@section('content')
    <nav class="breadcrumb" aria-label="Navigasi">
        <a href="{{ route('kamar.index') }}"><x-icon name="chevron-left" class="icon icon-sm" /> Kembali ke daftar kamar</a>
    </nav>
    <div class="page-head">
        <div>
            <h1>{{ $ubah ? "Ubah {$property->nama}" : 'Tambah properti kos' }}</h1>
            <p class="lead">{{ $ubah ? 'Perbarui informasi properti kos.' : 'Satu properti kos dapat berisi banyak kamar.' }}</p>
        </div>
    </div>

    <div class="card card-body">
        <form class="form" method="POST" action="{{ $ubah ? route('properti.update', $property) : route('properti.store') }}" novalidate>
            @csrf
            @if ($ubah)
                @method('PUT')
            @endif

            <div class="field">
                <label for="nama">Nama kos</label>
                <input id="nama" name="nama" type="text" value="{{ old('nama', $property->nama) }}" placeholder="mis. Kos Melati Putri atau Kos Kenanga Putra" required
                       @error('nama') class="is-invalid" aria-invalid="true" aria-describedby="nama-error" @enderror>
                <p class="hint">Sertakan kata "Putri", "Putra", atau "Campur" bila ingin menampilkan label kategori otomatis.</p>
                <x-field-error name="nama" />
            </div>

            <div class="field">
                <label for="alamat">Alamat</label>
                <input id="alamat" name="alamat" type="text" value="{{ old('alamat', $property->alamat) }}" placeholder="mis. Jl. Melati No. 12" required
                       @error('alamat') class="is-invalid" aria-invalid="true" aria-describedby="alamat-error" @enderror>
                <x-field-error name="alamat" />
            </div>

            <div class="field">
                <label for="nama_pemilik">Nama pemilik</label>
                <input id="nama_pemilik" name="nama_pemilik" type="text" value="{{ old('nama_pemilik', $property->nama_pemilik) }}" required
                       @error('nama_pemilik') class="is-invalid" aria-invalid="true" aria-describedby="nama_pemilik-error" @enderror>
                <x-field-error name="nama_pemilik" />
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan</button>
                <a class="btn btn-secondary" href="{{ route('kamar.index') }}">Batal</a>
            </div>
        </form>
    </div>

    @if ($ubah)
        <section class="card card-body danger-zone gap-top" aria-labelledby="hapus-properti">
            <h2 id="hapus-properti">Hapus properti</h2>
            <p class="muted danger-note">Semua kamar di properti ini ikut terhapus. Properti yang kamarnya punya riwayat kontrak tidak bisa dihapus.</p>
            <form method="POST" action="{{ route('properti.destroy', $property) }}"
                  data-confirm-title="Hapus properti?"
                  data-confirm-button="Ya, hapus properti"
                  data-confirm="{{ 'Hapus '.$property->nama.' beserta seluruh kamarnya?' }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-ghost"><x-icon name="trash" /> Hapus {{ $property->nama }}</button>
            </form>
        </section>
    @endif
@endsection
