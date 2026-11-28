@extends('layouts.app')
@use('App\Models\InvoiceRun')

@php
    $selesai = in_array($run->status, [InvoiceRun::STATUS_DONE, InvoiceRun::STATUS_FAILED], true);
    $urutan = [InvoiceRun::STATUS_PENDING => 1, InvoiceRun::STATUS_PROCESSING => 2, InvoiceRun::STATUS_DONE => 3, InvoiceRun::STATUS_FAILED => 3];
    $posisi = $urutan[$run->status] ?? 1;
@endphp

@section('title', 'Menerbitkan tagihan '.\App\Support\Tampilan::periode($run->periode))

@unless ($selesai)
    @section('refresh', '2')
@endunless

@section('content')
    <nav class="breadcrumb" aria-label="Navigasi">
        <a href="{{ route('tagihan.index') }}"><x-icon name="chevron-left" class="icon icon-sm" /> Kembali ke daftar tagihan</a>
    </nav>
    <div class="page-head">
        <div>
            <h1>Menerbitkan tagihan @periode($run->periode)</h1>
            <p class="lead">Tagihan disiapkan oleh worker di latar belakang, jadi kamu tidak perlu menunggu di halaman ini.</p>
        </div>
        <div>@include('web.partials.status-proses', ['run' => $run])</div>
    </div>

    <section class="card card-body" aria-live="polite">
        <ol class="steps">
            <li class="step {{ $posisi > 1 ? 'step-done' : 'step-active' }}">
                <span class="step-dot">@if ($posisi > 1)<x-icon name="check" class="icon icon-sm" />@else 1 @endif</span>
                Masuk antrean
            </li>
            <li class="step {{ $posisi > 2 ? 'step-done' : ($posisi === 2 ? 'step-active' : '') }}">
                <span class="step-dot">@if ($posisi > 2)<x-icon name="check" class="icon icon-sm" />@else 2 @endif</span>
                Diproses worker
            </li>
            <li class="step {{ $run->status === InvoiceRun::STATUS_DONE ? 'step-done' : '' }}">
                <span class="step-dot">@if ($run->status === InvoiceRun::STATUS_DONE)<x-icon name="check" class="icon icon-sm" />@else 3 @endif</span>
                Selesai
            </li>
        </ol>

        @if ($run->status === InvoiceRun::STATUS_DONE)
            <div class="alert alert-success mt-0" role="status">
                <x-icon name="check-circle" />
                <div class="alert-body">
                    @if ($run->jumlah_dibuat > 0)
                        <strong>Selesai! {{ $run->jumlah_dibuat }} tagihan baru diterbitkan.</strong>
                    @else
                        <strong>Selesai, tidak ada tagihan baru.</strong>
                    @endif
                    @if ($run->jumlah_dilewati > 0)
                        <p>{{ $run->jumlah_dilewati }} penyewa dilewati karena tagihan @periode($run->periode) mereka sudah ada, jadi tidak ada tagihan ganda.</p>
                    @endif
                </div>
            </div>
            <div class="form-actions">
                <a class="btn btn-primary" href="{{ route('tagihan.index', ['periode' => $run->periode]) }}">Lihat tagihan @periode($run->periode) <x-icon name="arrow-right" /></a>
                <a class="btn btn-secondary" href="{{ route('beranda') }}">Ke beranda</a>
            </div>
        @elseif ($run->status === InvoiceRun::STATUS_FAILED)
            <div class="alert alert-danger mt-0" role="alert">
                <x-icon name="alert" />
                <div class="alert-body">
                    <strong>Penerbitan tagihan gagal.</strong>
                    <p>{{ $run->pesan_error ?: 'Terjadi kesalahan pada worker.' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('tagihan.terbitkan') }}" class="inline-form">
                @csrf
                <input type="hidden" name="periode" value="{{ $run->periode }}">
                <button type="submit" class="btn btn-primary">Coba lagi</button>
            </form>
        @else
            <p class="note mt-0">
                <span class="spinner" aria-hidden="true"></span>
                <span>{{ $run->status === InvoiceRun::STATUS_PROCESSING ? 'Worker sedang membuat tagihan…' : 'Permintaan sudah masuk antrean, sebentar lagi diproses worker.' }} Halaman ini diperbarui otomatis.</span>
            </p>
        @endif

        <p class="cell-sub gap-top">Proses #{{ $run->id }} · dibuat {{ $run->created_at?->locale('id')->translatedFormat('j M Y, H:i:s') }}</p>
    </section>
@endsection
