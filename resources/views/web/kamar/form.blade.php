@extends('layouts.app')

@php($ubah = $room->exists)
@section('title', $ubah ? "Ubah kamar {$room->nomor}" : 'Tambah kamar')

@section('content')
    <nav class="breadcrumb" aria-label="Navigasi">
        <a href="{{ route('kamar.index') }}"><x-icon name="chevron-left" class="icon icon-sm" /> Kembali ke daftar kamar</a>
    </nav>
    <div class="page-head">
        <div>
            <h1>{{ $ubah ? "Ubah kamar {$room->nomor}" : 'Tambah kamar' }}</h1>
            <p class="lead">{{ $ubah ? $room->property->nama : 'Isi nomor kamar dan harga sewa per bulan.' }}</p>
        </div>
    </div>

    <div class="card card-body">
        <form class="form" method="POST" action="{{ $ubah ? route('kamar.update', $room) : route('kamar.store') }}" novalidate>
            @csrf
            @if ($ubah)
                @method('PUT')
            @else
                <div class="field">
                    <label for="property_id">Properti</label>
                    <select id="property_id" name="property_id" required
                            @error('property_id') class="is-invalid" aria-invalid="true" aria-describedby="property_id-error" @enderror>
                        <option value="">Pilih properti</option>
                        @foreach ($properties as $p)
                            <option value="{{ $p->id }}" @selected(old('property_id', $room->property_id) == $p->id)>{{ $p->nama }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="property_id" />
                </div>
            @endif

            <div class="field-row">
                <div class="field">
                    <label for="nomor">Nomor kamar</label>
                    <input id="nomor" name="nomor" type="text" value="{{ old('nomor', $room->nomor) }}" placeholder="mis. A1" maxlength="20" required
                           @error('nomor') class="is-invalid" aria-invalid="true" aria-describedby="nomor-error" @enderror>
                    <x-field-error name="nomor" />
                </div>
                <div class="field">
                    <label for="harga_bulanan">Harga sewa per bulan</label>
                    <div class="input-prefix">
                        <span aria-hidden="true">Rp</span>
                        <input id="harga_bulanan" name="harga_bulanan" type="number" inputmode="numeric" min="1" step="1000"
                               value="{{ old('harga_bulanan', $room->harga_bulanan) }}" placeholder="1200000" required
                               @error('harga_bulanan') class="is-invalid" aria-invalid="true" aria-describedby="harga_bulanan-error" @enderror>
                    </div>
                    <x-field-error name="harga_bulanan" />
                </div>
            </div>

            @if ($ubah)
                <p class="note"><x-icon name="info" class="icon icon-sm" /> Perubahan harga hanya berlaku untuk kontrak baru. Kontrak yang sedang berjalan tetap memakai harga saat kontrak dibuat.</p>
            @endif

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan</button>
                <a class="btn btn-secondary" href="{{ route('kamar.index') }}">Batal</a>
            </div>
        </form>
    </div>

    @if ($ubah)
        <section class="card card-body danger-zone gap-top" aria-labelledby="hapus-kamar">
            <h2 id="hapus-kamar">Hapus kamar</h2>
            <p class="muted danger-note">Kamar yang punya riwayat kontrak sewa tidak bisa dihapus.</p>
            <form method="POST" action="{{ route('kamar.destroy', $room) }}"
                  data-confirm-title="Hapus kamar?"
                  data-confirm-button="Ya, hapus kamar"
                  data-confirm="{{ 'Hapus Kamar '.$room->nomor.' dari '.$room->property->nama.'?' }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-ghost"><x-icon name="trash" /> Hapus kamar {{ $room->nomor }}</button>
            </form>
        </section>
    @endif
@endsection
