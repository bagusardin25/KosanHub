<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Helper format tampilan untuk halaman web (rupiah, tanggal Indonesia, dll.).
 */
class Tampilan
{
    public static function rupiah(int|float|null $nilai): string
    {
        return 'Rp'.number_format((int) $nilai, 0, ',', '.');
    }

    /** Contoh: 21 Nov 2026 */
    public static function tanggal(CarbonInterface|string|null $tanggal): string
    {
        if ($tanggal === null || $tanggal === '') {
            return '-';
        }

        return CarbonImmutable::parse($tanggal)->locale('id')->translatedFormat('j M Y');
    }

    /** Contoh: "2026-11" menjadi "November 2026" */
    public static function periode(?string $periode): string
    {
        if (! $periode) {
            return '-';
        }

        return CarbonImmutable::createFromFormat('!Y-m', $periode)->locale('id')->translatedFormat('F Y');
    }

    /** Contoh: "Andi Pratama" menjadi "AP" */
    public static function inisial(string $nama): string
    {
        return Str::of($nama)->explode(' ')->filter()->take(2)
            ->map(fn (string $kata) => Str::upper(Str::substr($kata, 0, 1)))
            ->implode('');
    }

    /** Nomor HP Indonesia ke format wa.me, contoh: 0812-3456 menjadi 628123456. */
    public static function nomorWhatsapp(?string $telepon): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $telepon);

        if ($angka === '') {
            return null;
        }

        if (str_starts_with($angka, '0')) {
            return '62'.substr($angka, 1);
        }

        if (str_starts_with($angka, '8')) {
            return '62'.$angka;
        }

        return $angka;
    }

    public static function sapaan(?CarbonInterface $waktu = null): string
    {
        $jam = ($waktu ?? now())->hour;

        return match (true) {
            $jam >= 4 && $jam < 11 => 'Selamat pagi',
            $jam >= 11 && $jam < 15 => 'Selamat siang',
            $jam >= 15 && $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    /**
     * Mengenali kategori kos dari nama properti agar label Putri/Putra/Campur
     * tampil jelas dan konsisten di seluruh antarmuka.
     *
     * @return array{label: string, singkat: string, tone: string}|null
     */
    public static function kategoriKos(?string $namaProperti): ?array
    {
        $nama = (string) $namaProperti;

        if (preg_match('/\bputri\b/i', $nama) === 1) {
            return ['label' => 'Khusus Putri', 'singkat' => 'Putri', 'tone' => 'putri'];
        }

        if (preg_match('/\bputra\b/i', $nama) === 1) {
            return ['label' => 'Khusus Putra', 'singkat' => 'Putra', 'tone' => 'putra'];
        }

        if (preg_match('/\bcampur\b/i', $nama) === 1) {
            return ['label' => 'Campur', 'singkat' => 'Campur', 'tone' => 'campur'];
        }

        return null;
    }
}
