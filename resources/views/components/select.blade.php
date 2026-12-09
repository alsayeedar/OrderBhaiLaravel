@props([
    'disabled' => false,
    'error' => false,
])

@php
    $errorClass = $error ? 'field-control-error' : '';
@endphp

<select
    @disabled($disabled)
    @if ($error) aria-invalid="true" @endif
    {{ $attributes->merge(['class' => trim("field-control {$errorClass}")]) }}
>
    {{ $slot }}
</select>
