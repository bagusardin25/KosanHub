@props(['properti', 'kamar', 'showKategori' => false])
<span {{ $attributes->merge(['class' => 'hunian-chip']) }}>
    <x-icon name="building" class="icon icon-xs" />
    <span class="hunian-properti">{{ $properti }}</span>
    <span class="hunian-sep" aria-hidden="true">·</span>
    <span class="hunian-kamar">Kamar {{ $kamar }}</span>
</span>
