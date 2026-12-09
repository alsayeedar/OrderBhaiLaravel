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
    {{ $attributes->merge(['class' => trim("block w-full px-3 py-2 bg-paper text-ink border border-line-strong rounded-md text-sm placeholder:text-muted focus:border-2 focus:border-ink focus:px-[11px] focus:py-[7px] focus:ring-0 focus:outline-none {$errorClass}")]) }}
>{{ $slot }}</textarea>
