@props(['nama', 'singkat' => false])
@php($kategori = \App\Support\Tampilan::kategoriKos($nama))
@if ($kategori)
    <span {{ $attributes->merge(['class' => 'kos-tag']) }}>
        {{ $singkat ? $kategori['singkat'] : $kategori['label'] }}
    </span>
@endif
