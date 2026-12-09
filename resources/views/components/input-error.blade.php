@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'mt-1.5 space-y-1 text-sm text-ink']) }}>
        @foreach ((array) $messages as $message)
            @php
                $text = (string) $message;
                $formatted = str_starts_with($text, 'Error:') ? $text : 'Error: ' . $text;
            @endphp
            <li>{{ $formatted }}</li>
        @endforeach
    </ul>
@endif
