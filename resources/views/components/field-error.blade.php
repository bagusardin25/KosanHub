@props(['name'])
@error($name)
    <p class="error" id="{{ $name }}-error">
        <x-icon name="alert" class="icon icon-sm" />
        <span>{{ $message }}</span>
    </p>
@enderror
