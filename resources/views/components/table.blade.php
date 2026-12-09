@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'w-full overflow-x-auto']) }}>
    <table class="w-full border-collapse text-left text-sm">
        @if (!empty($headers) || isset($head))
            <thead>
                <tr class="border-b border-line text-sm font-medium text-muted">
                    @isset($head)
                        {{ $head }}
                    @else
                        @foreach ($headers as $header)
                            @php
                                $isArray = is_array($header);
                                $label = $isArray ? ($header['label'] ?? '') : $header;
                                $align = $isArray && ($header['align'] ?? 'left') === 'right' ? 'text-right' : 'text-left';
                            @endphp
                            <th scope="col" class="py-3 px-2 font-medium {{ $align }}">{{ $label }}</th>
                        @endforeach
                    @endisset
                </tr>
            </thead>
        @endif
        <tbody class="divide-y divide-line">
            {{ $slot }}
        </tbody>
    </table>
</div>
