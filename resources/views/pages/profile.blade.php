@php
    $profile = $pageData ?? [];
    $completion = $profile['completion'] ?? [];
    $filled = (int) ($completion['filled'] ?? 0);
    $total = (int) ($completion['total'] ?? 0);
    $pct = $total > 0 ? (int) round(($filled / $total) * 100) : 0;
    $emptyFields = $completion['empty_fields'] ?? [];
@endphp

<div class="space-y-6">
    {{-- Profile Hero --}}
    <x-account::page-header
        :title="$profile['name'] ?: __('account.profile.unnamed')"
        :subtitle="$profile['email'] ?: ''"
        color="indigo"
    >
        <x-slot:icon>
            <x-account::avatar :name="$profile['initials'] ?? '?'" size="lg" gradient="from-indigo-500 to-purple-600" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge :class="! empty($profile['email_verified_at']) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'">
                <x-account::icon :name="! empty($profile['email_verified_at']) ? 'check' : 'alert-circle'" class="mr-1 h-3 w-3" />
                {{ ! empty($profile['email_verified_at']) ? __('account.overview.email_verified') : __('account.overview.email_pending') }}
            </x-account::badge>
            @if (! empty($profile['created_at']))
                <x-account::badge class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    <x-account::icon name="info" class="mr-1 h-3 w-3" />
                    {{ __('account.profile.member_since', ['date' => \Carbon\Carbon::parse($profile['created_at'])->isoFormat('MMMM YYYY')]) }}
                </x-account::badge>
            @endif
        </x-slot:badges>

        <x-slot:meta>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                        <x-account::icon name="check" class="{{ $pct === 100 ? 'text-emerald-500' : 'text-amber-500' }} h-4 w-4" />
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('account.profile.profile_complete', ['pct' => $pct]) }}
                        </span>
                    </div>
                    <div class="h-1.5 w-32 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                        <div class="h-full rounded-full transition-all {{ $pct === 100 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $filled }}/{{ $total }} {{ __('account.profile.fields_filled') }}
                </span>
            </div>

            @if (count($emptyFields) > 0)
                <div class="mt-3 flex flex-wrap items-center gap-1.5">
                    @foreach ($emptyFields as $field)
                        <x-account::badge class="bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                            <x-account::icon name="alert-circle" class="mr-1 h-3 w-3" />
                            {{ $field['label'] }}
                        </x-account::badge>
                    @endforeach
                </div>
            @endif
        </x-slot:meta>
    </x-account::page-header>

    {{-- Filament Form --}}
    {{ $this->form }}

    {{-- Account Meta --}}
    <x-account::account-card>
        <div class="p-4 sm:p-6">
            <x-account::section-header title="{{ __('account.profile.account_section') }}" description="{{ __('account.profile.account_section_desc') }}" />

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-account::readonly-field :label="__('account.profile.created')" :value="$profile['created_at'] ? \Carbon\Carbon::parse($profile['created_at'])->format('M j, Y') : null" />
                <x-account::readonly-field :label="__('account.profile.name')" :value="$profile['name'] ?: null" />
            </div>
        </div>
    </x-account::account-card>
</div>
