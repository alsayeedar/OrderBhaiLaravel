@php
    $initialTab = request()->query('tab', 'members');
    if ($errors->hasAny(['name', 'email', 'role', 'password', 'limit']) || old('email')) {
        $initialTab = 'add';
    }
    if (! in_array($initialTab, ['members', 'add'], true)) {
        $initialTab = 'members';
    }
@endphp

<x-app-layout :title="__('Team')">
    <x-page-header
        :title="__('Team')"
        :subtitle="__(':used of :limit team members on :plan plan', [
            'used' => $userCount,
            'limit' => $userLimit,
            'plan' => $plan?->name ?? 'Free',
        ])"
    />

    <div class="mt-6 space-y-6" x-data="{ tab: @js($initialTab) }">
        @error('limit')
            <x-notice variant="important" :title="__('Team member limit reached.')">
                {{ $message }}
            </x-notice>
        @enderror

        @if (! $canAddUser && ! $errors->has('limit'))
            <x-notice variant="important" :title="__('Team member limit reached.')">
                {{ __('Your :plan plan allows up to :limit team member(s). Upgrade your plan to add more.', [
                    'plan' => $plan?->name ?? 'Current',
                    'limit' => $userLimit,
                ]) }}
            </x-notice>
        @endif

        <div data-tour="team-tabs" class="flex flex-wrap items-center gap-6 border-b border-line" role="tablist" aria-label="{{ __('Team sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'members').toString()"
                @click="tab = 'members'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'members' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Team members') }} ({{ $members->count() }})
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'add').toString()"
                @click="tab = 'add'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'add' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Add team member') }}
            </button>
        </div>

        <!-- Members tab -->
        <div x-show="tab === 'members'">
            <!-- Desktop table -->
            <div class="hidden sm:block">
                <x-table :headers="[__('Name'), __('Email'), __('Role'), __('Actions')]">
                    @foreach ($members as $member)
                        <tr class="h-[52px] hover:bg-surface">
                            <td class="py-3 px-2 font-medium text-ink">
                                {{ $member->name }}
                                @if ($member->id === auth()->id())
                                    <span class="text-xs text-muted">({{ __('You') }})</span>
                                @endif
                            </td>
                            <td class="py-3 px-2 text-muted">{{ $member->email }}</td>
                            <td class="py-3 px-2">
                                @if ($member->isOwner())
                                    <span class="text-sm font-medium text-ink">{{ $member->role->label() }}</span>
                                @else
                                    <form method="POST" action="{{ route('team.update', $member) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label for="role-{{ $member->id }}" class="sr-only">{{ __('Role for :name', ['name' => $member->name]) }}</label>
                                        <x-select id="role-{{ $member->id }}" name="role" class="w-36">
                                            @foreach ($assignableRoles as $roleOption)
                                                <option value="{{ $roleOption->value }}" @selected($member->role === $roleOption)>
                                                    {{ $roleOption->label() }}
                                                </option>
                                            @endforeach
                                        </x-select>
                                        <x-button type="submit" variant="secondary">{{ __('Update') }}</x-button>
                                    </form>
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                @if (! $member->isOwner() && $member->id !== auth()->id())
                                    <x-button
                                        type="button"
                                        variant="destructive"
                                        @click="$dispatch('open-modal', 'remove-member-{{ $member->id }}')"
                                    >
                                        {{ __('Remove') }}
                                    </x-button>

                                    <x-modal
                                        name="remove-member-{{ $member->id }}"
                                        :title="__('Remove :name?', ['name' => $member->name])"
                                        :description="__('They will lose access to :shop right away.', ['shop' => $tenant->shop_name])"
                                    >
                                        <form method="POST" action="{{ route('team.destroy', $member) }}">
                                            @csrf
                                            @method('DELETE')
                                            <div class="mt-4 flex items-center justify-end gap-3">
                                                <x-button type="button" variant="secondary" @click="$dispatch('close')">{{ __('Cancel') }}</x-button>
                                                <x-button type="submit" variant="destructive">{{ __('Remove member') }}</x-button>
                                            </div>
                                        </form>
                                    </x-modal>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <!-- Mobile stacked blocks -->
            <div class="sm:hidden divide-y divide-line border-t border-b border-line">
                @foreach ($members as $member)
                    <div class="py-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-ink">{{ $member->name }}</span>
                            <span class="text-sm text-muted">{{ $member->role?->label() }}</span>
                        </div>
                        <p class="text-sm text-muted">{{ $member->email }}</p>

                        @if (! $member->isOwner() && $member->id !== auth()->id())
                            <form method="POST" action="{{ route('team.update', $member) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <label for="mobile-role-{{ $member->id }}" class="sr-only">{{ __('Role') }}</label>
                                <x-select id="mobile-role-{{ $member->id }}" name="role" class="flex-1">
                                    @foreach ($assignableRoles as $roleOption)
                                        <option value="{{ $roleOption->value }}" @selected($member->role === $roleOption)>
                                            {{ $roleOption->label() }}
                                        </option>
                                    @endforeach
                                </x-select>
                                <x-button type="submit" variant="secondary">{{ __('Update') }}</x-button>
                            </form>

                            <form method="POST" action="{{ route('team.destroy', $member) }}" onsubmit="return confirm('Remove {{ e($member->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="destructive" class="w-full">{{ __('Remove member') }}</x-button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Add member tab -->
        <section x-show="tab === 'add'" x-cloak class="max-w-xl border border-line rounded-md p-6">
            <h2 class="text-lg font-semibold text-ink mb-4">{{ __('Add team member') }}</h2>

            <form method="POST" action="{{ route('team.store') }}" class="space-y-4">
                @csrf

                <div>
                    <x-label for="member-name" :value="__('Name')" />
                    <x-input id="member-name" name="name" type="text" :value="old('name')" :error="$errors->has('name')" required />
                    <x-field-error :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-label for="member-email" :value="__('Email')" />
                    <x-input id="member-email" name="email" type="email" :value="old('email')" :error="$errors->has('email')" required />
                    <x-field-error :messages="$errors->get('email')" />
                </div>

                <div>
                    <x-label for="member-role" :value="__('Role')" />
                    <x-select id="member-role" name="role" :error="$errors->has('role')">
                        @foreach ($assignableRoles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected(old('role') === $roleOption->value)>
                                {{ $roleOption->label() }}
                            </option>
                        @endforeach
                    </x-select>
                    <x-field-error :messages="$errors->get('role')" />
                </div>

                <div>
                    <x-label for="member-password" :value="__('Temporary password')" />
                    <x-input id="member-password" name="password" type="password" :error="$errors->has('password')" required />
                    <x-field-error :messages="$errors->get('password')" />
                </div>

                <div class="pt-2">
                    <x-button type="submit" :disabled="! $canAddUser" :full-mobile="true">
                        {{ __('Add member') }}
                    </x-button>
                </div>
            </form>
        </section>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_team_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'team-tabs', 'title' => __('tour.team.tabs_title'), 'body' => __('tour.team.tabs_body')],
        ]"
    />
</x-app-layout>
