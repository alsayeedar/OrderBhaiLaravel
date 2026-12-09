@props(['messages' => null])

@php
    $list = is_array($messages) ? $messages : ($messages ? [$messages] : []);
@endphp

@if ($list)
    <ul {{ $attributes->merge(['class' => 'mt-1.5 space-y-1 text-sm text-ink']) }}>
        @foreach ($list as $message)
            @php
                $text = (string) $message;
                $formatted = str_starts_with($text, 'Error:') ? $text : 'Error: ' . $text;
            @endphp
            <li>{{ $formatted }}</li>
        @endforeach
    </ul>
@endif
