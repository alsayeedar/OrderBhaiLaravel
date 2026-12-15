@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'w-full overflow-x-auto']) }}>
    <table class="w-full border-collapse text-left text-sm">
        @if (!empty($headers) || isset($head))
            <thead class="font-mono text-xs text-wizard/65">
                <tr class="border-b border-wizard/15">
                    @isset($head)
                        {{ $head }}
                    @else
                        @foreach ($headers as $header)
                            @php
                                $isArray = is_array($header);
                                $label = $isArray ? ($header['label'] ?? '') : $header;
                                $align = $isArray && ($header['align'] ?? 'left') === 'right' ? 'text-right' : 'text-left';
                            @endphp
                            <th scope="col" class="py-3 px-2 font-normal {{ $align }}">{{ $label }}</th>
                        @endforeach
                    @endisset
                </tr>
            </thead>
        @endif
        <tbody class="divide-y divide-wizard/10">
            {{ $slot }}
        </tbody>
    </table>
</div>
