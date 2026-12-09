<section class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24 border-b border-line">
    <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-ink">
        {{ __('landing.problem.headline') }}
    </h2>

    <div class="mt-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-5 border border-line rounded-md p-6">
            <h3 class="text-lg font-semibold text-ink mb-4">{{ __('landing.problem.today_label') }}</h3>
            <ul class="space-y-3 text-base text-muted">
                @foreach (__('landing.problem.today_lines') as $line)
                    <li class="border-b border-line pb-2 last:border-b-0 last:pb-0">{{ $line }}</li>
                @endforeach
            </ul>
        </div>

        <div class="lg:col-span-7 border border-ink rounded-md p-6">
            <h3 class="text-lg font-semibold text-ink mb-4">{{ __('landing.problem.with_label') }}</h3>
            <table class="w-full border-collapse text-sm text-left">
                <thead>
                    <tr class="border-b border-line text-muted">
                        <th class="py-2 font-medium">{{ __('Order') }}</th>
                        <th class="py-2 font-medium">{{ __('Customer') }}</th>
                        <th class="py-2 text-right font-medium">{{ __('Total') }}</th>
                        <th class="py-2 text-right font-medium">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr>
                        <td class="py-3 font-medium">OB-000124</td>
                        <td class="py-3">Rahima Akter</td>
                        <td class="py-3 text-right tabular-nums">৳ 2,500</td>
                        <td class="py-3 text-right"><x-badge status="delivered" /></td>
                    </tr>
                    <tr>
                        <td class="py-3 font-medium">OB-000125</td>
                        <td class="py-3">Karim Uddin</td>
                        <td class="py-3 text-right tabular-nums">৳ 1,850</td>
                        <td class="py-3 text-right"><x-badge status="shipped" /></td>
                    </tr>
                    <tr>
                        <td class="py-3 font-medium">OB-000126</td>
                        <td class="py-3">Farhana Yasmin</td>
                        <td class="py-3 text-right tabular-nums">৳ 12,850</td>
                        <td class="py-3 text-right"><x-badge status="confirmed" /></td>
                    </tr>
                </tbody>
            </table>
            <p class="mt-4 pt-3 border-t border-ink text-base font-semibold text-ink tabular-nums">
                {{ __('landing.problem.with_owed') }}
            </p>
        </div>
    </div>

    <p class="mt-6 text-base text-ink max-w-[65ch]">
        {{ __('landing.problem.closing') }}
    </p>
</section>
