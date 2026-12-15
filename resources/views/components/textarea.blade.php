@props([
    'disabled' => false,
    'error' => false,
    'rows' => 3,
])

@php
    $errorClass = $error ? 'field-control-error' : '';
@endphp

<textarea
    rows="{{ $rows }}"
    @disabled($disabled)
    @if ($error) aria-invalid="true" @endif
    {{ $attributes->merge(['class' => trim("block w-full px-3.5 py-2.5 bg-white text-wizard border-[1.5px] border-wizard rounded-[10px] text-sm placeholder:text-wizard/45 focus:bg-lime/15 focus:border-wizard focus:ring-0 focus:outline-none {$errorClass}")]) }}
>{{ $slot }}</textarea>
