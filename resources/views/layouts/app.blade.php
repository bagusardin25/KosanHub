@php
    $grupMenu = [
        'Ringkasan' => [
            ['route' => 'beranda', 'aktif' => 'beranda', 'label' => 'Beranda', 'icon' => 'home'],
        ],
        'Hunian & Penyewa' => [
            ['route' => 'kamar.index', 'aktif' => ['kamar.*', 'properti.*'], 'label' => 'Kamar & Kos', 'icon' => 'door'],
            ['route' => 'penyewa.index', 'aktif' => 'penyewa.*', 'label' => 'Penyewa', 'icon' => 'users'],
            ['route' => 'kontrak.index', 'aktif' => 'kontrak.*', 'label' => 'Kontrak sewa', 'icon' => 'file'],
        ],
        'Keuangan' => [
            ['route' => 'tagihan.index', 'aktif' => 'tagihan.*', 'label' => 'Tagihan', 'icon' => 'receipt'],
            ['route' => 'tunggakan', 'aktif' => 'tunggakan', 'label' => 'Tunggakan', 'icon' => 'alert'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · KosanHub</title>
    @hasSection('refresh')
        <meta http-equiv="refresh" content="@yield('refresh')">
    @endif
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ config('app.version') }}-ui5">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/kosanhub.css') }}?v={{ config('app.version') }}-ui5">
    <script src="{{ asset('js/kosanhub.js') }}?v={{ config('app.version') }}-ui5" defer></script>
</head>
<body>
<a class="skip-link" href="#konten">Langsung ke konten</a>

<div class="app">
    <header class="sidebar">
        <a class="brand" href="{{ route('beranda') }}">
            <span class="brand-mark"><x-logo /></span>
            <span class="brand-text">
                <span class="brand-name">KosanHub</span>
                <span class="brand-sub">Manajemen Kos &amp; Tagihan</span>
            </span>
        </a>

        <nav class="nav" aria-label="Menu utama">
            @foreach ($grupMenu as $judulGrup => $items)
                <span class="nav-section">{{ $judulGrup }}</span>
                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['aktif'])) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" />
                        <span>{{ $item['label'] }}</span>
                        @if ($item['route'] === 'tunggakan' && $jumlahTunggakan > 0)
                            <span class="nav-badge" aria-label="{{ $jumlahTunggakan }} tagihan menunggak">{{ $jumlahTunggakan }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="sidebar-foot">
            <strong>KosanHub</strong>
            Pengelolaan kos &amp; tagihan bulanan<br>
            Versi {{ config('app.version') }}
        </div>
    </header>

    <main class="main" id="konten">
        <div class="content">
            @if (session('sukses'))
                <div class="alert alert-success" role="status">
                    <x-icon name="check-circle" />
                    <div class="alert-body">{{ session('sukses') }}</div>
                    <button type="button" class="alert-close" data-dismiss-alert aria-label="Tutup pesan">
                        <x-icon name="x" class="icon icon-sm" />
                    </button>
                </div>
            @endif

            @if (session('gagal'))
                <div class="alert alert-danger" role="alert">
                    <x-icon name="alert" />
                    <div class="alert-body">{{ session('gagal') }}</div>
                    <button type="button" class="alert-close" data-dismiss-alert aria-label="Tutup pesan">
                        <x-icon name="x" class="icon icon-sm" />
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <x-icon name="alert" />
                    <div class="alert-body">
                        <strong>Ada isian yang perlu diperbaiki.</strong>
                        <p>{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<dialog id="kosanhub-confirm" class="confirm-dialog" aria-labelledby="confirm-title" aria-describedby="confirm-message">
    <div class="confirm-dialog-body">
        <span class="confirm-dialog-icon" aria-hidden="true"><x-icon name="alert" /></span>
        <div>
            <h2 class="confirm-dialog-title" id="confirm-title" data-confirm-title>Konfirmasi tindakan</h2>
            <p class="confirm-dialog-text" id="confirm-message" data-confirm-message></p>
        </div>
    </div>
    <div class="confirm-dialog-actions">
        <button type="button" class="btn btn-secondary btn-sm" data-confirm-cancel>Batal</button>
        <button type="button" class="btn btn-danger btn-sm" data-confirm-ok>Ya, lanjutkan</button>
    </div>
</dialog>
</body>
</html>
