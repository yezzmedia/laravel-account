@php
    $profile = $pageData ?? [];
    $completion = $profile['completion'] ?? [];
    $filled = (int) ($completion['filled'] ?? 0);
    $total = (int) ($completion['total'] ?? 0);
    $pct = $total > 0 ? (int) round(($filled / $total) * 100) : 0;
    $emptyFields = $completion['empty_fields'] ?? [];

    $pctColor = $pct === 100 ? 'emerald' : 'amber';
    $pctColorBar = $pct === 100 ? 'bg-emerald-400' : 'bg-amber-400';
    $pctColorBg = $pct === 100 ? 'bg-emerald-50 dark:bg-emerald-900/20' : 'bg-amber-50 dark:bg-amber-900/20';
    $pctColorIcon = $pct === 100 ? 'text-emerald-500' : 'text-amber-500';
    $pctColorProgress = $pct === 100 ? 'bg-emerald-500' : 'bg-amber-500';
@endphp

<div class="space-y-6">
    {{-- Profile Hero --}}
    <x-account::page-header
        :title="$profile['name'] ?: __('account::profile.unnamed')"
        :subtitle="$profile['email'] ?: ''"
        color="indigo"
    >
        <x-slot:icon>
            <x-account::avatar :name="$profile['initials'] ?? '?'" size="lg" gradient="from-indigo-500 to-purple-600" :src="$profile['avatar_url'] ?? null" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge :class="! empty($profile['email_verified_at']) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'">
                <x-account::icon :name="! empty($profile['email_verified_at']) ? 'check' : 'alert-circle'" class="mr-1 h-3 w-3" />
                {{ ! empty($profile['email_verified_at']) ? __('account::overview.email_verified') : __('account::overview.email_pending') }}
            </x-account::badge>
            @if (! empty($profile['created_at']))
                <x-account::badge class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    <x-account::icon name="info" class="mr-1 h-3 w-3" />
                    {{ __('account::profile.member_since', ['date' => \Carbon\Carbon::parse($profile['created_at'])->isoFormat('MMMM YYYY')]) }}
                </x-account::badge>
            @endif
            @if (count($emptyFields) > 0)
                @foreach ($emptyFields as $field)
                    <x-account::badge class="bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                        <x-account::icon name="alert-circle" class="mr-1 h-3 w-3" />
                        {{ $field['label'] }}
                    </x-account::badge>
                @endforeach
            @endif
        </x-slot:badges>
    </x-account::page-header>

    {{-- Profile Completion --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-1 h-4 {{ $pctColorBar }}"></span>
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    {{ __('account::profile.profile_complete', ['pct' => $pct]) }}
                </h2>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="flex-shrink-0 w-12 h-12 {{ $pctColorBg }} flex items-center justify-center">
                        <x-account::icon name="check" class="h-6 w-6 {{ $pctColorIcon }}" />
                    </span>
                    <div>
                        <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $pct }}%</div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $filled }}/{{ $total }} {{ __('account::profile.fields_filled') }}
                        </div>
                    </div>
                </div>
                <div class="flex-1 max-w-xs">
                    <div class="h-2 w-full bg-gray-200 dark:bg-gray-700">
                        <div class="h-full {{ $pctColorProgress }} transition-all" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Profile Photo --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-1 h-4 bg-indigo-400"></span>
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    Profile Photo
                </h2>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="flex-shrink-0">
                    <x-account::avatar :name="$profile['initials'] ?? '?'" size="xl" gradient="from-indigo-500 to-purple-600" :src="$profile['avatar_url'] ?? null" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-3">
                        Upload a new profile photo. JPG or PNG up to 2 MB.
                    </p>
                    <div class="flex items-center gap-2">
                        <input type="file"
                            wire:model="avatarUpload"
                            accept="image/jpeg,image/png"
                            class="text-xs text-gray-500 dark:text-gray-400 file:border file:border-gray-300 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-gray-700 hover:file:bg-gray-50 dark:file:border-gray-600 dark:file:bg-gray-800 dark:file:text-gray-300 dark:hover:file:bg-gray-700"
                        />
                        @if ($avatarUpload)
                            <button type="button"
                                wire:click="updateAvatar"
                                wire:loading.attr="disabled"
                                class="border border-indigo-300 bg-white px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-50 dark:border-indigo-700 dark:bg-gray-800 dark:text-indigo-300 dark:hover:bg-indigo-900/20 disabled:opacity-50 disabled:cursor-not-allowed">
                                Upload
                            </button>
                        @endif
                    </div>
                    <div wire:loading wire:target="avatarUpload" class="mt-2 text-xs text-gray-400 dark:text-gray-500">Uploading...</div>
                    @error('avatarUpload') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Personal Information Form --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="divide-y divide-gray-200 dark:divide-gray-800">

            {{-- Identity --}}
            <div class="p-4 sm:p-6">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-1 h-4 bg-indigo-400"></span>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        {{ __('account::profile.identity_section') }}
                    </h2>
                </div>
                <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                    {{ __('account::profile.identity_section_desc') }}
                </p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('account::profile.name') }}</label>
                        <input type="text" wire:model="data.first_name" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" placeholder="First name" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">&nbsp;</label>
                        <input type="text" wire:model="data.last_name" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" placeholder="Last name" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Display name</label>
                        <input type="text" wire:model="data.display_name" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Job title</label>
                        <input type="text" wire:model="data.job_title" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Company</label>
                        <input type="text" wire:model="data.company" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
            </div>

            {{-- Language & Region --}}
            <div class="p-4 sm:p-6">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-1 h-4 bg-indigo-400"></span>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        Language & Region
                    </h2>
                </div>
                <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                    Choose your preferred language and timezone.
                </p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            <x-account::icon name="globe" class="h-3.5 w-3.5 inline-block mr-1" />
                            Language
                        </label>
                        <select wire:model="data.locale" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                            <option value="">—</option>
                            <option value="en">English</option>
                            <option value="de">Deutsch</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            <x-account::icon name="globe" class="h-3.5 w-3.5 inline-block mr-1" />
                            Timezone
                        </label>
                        <select wire:model="data.timezone" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                            <option value="">—</option>
                            <option value="UTC">UTC</option>
                            <option value="Europe/Berlin">Europe/Berlin (CET)</option>
                            <option value="Europe/London">Europe/London (GMT)</option>
                            <option value="America/New_York">America/New York (EST)</option>
                            <option value="America/Chicago">America/Chicago (CST)</option>
                            <option value="America/Los_Angeles">America/Los Angeles (PST)</option>
                            <option value="Asia/Tokyo">Asia/Tokyo (JST)</option>
                            <option value="Asia/Shanghai">Asia/Shanghai (CST)</option>
                            <option value="Australia/Sydney">Australia/Sydney (AEST)</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Details --}}
            <div class="p-4 sm:p-6">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-1 h-4 bg-gray-300 dark:bg-gray-600"></span>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        {{ __('account::profile.details_section') }}
                    </h2>
                </div>
                <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                    {{ __('account::profile.details_section_desc') }}
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Bio</label>
                        <textarea wire:model="data.bio" rows="3" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone</label>
                        <input type="text" wire:model="data.phone" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
            </div>

            {{-- Address --}}
            <div class="p-4 sm:p-6">
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-1 h-4 bg-gray-300 dark:bg-gray-600"></span>
                    <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        {{ __('account::profile.address_section') }}
                    </h2>
                </div>
                <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                    {{ __('account::profile.address_section_desc') }}
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Address line 1</label>
                        <input type="text" wire:model="data.address_line_1" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Address line 2</label>
                        <input type="text" wire:model="data.address_line_2" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Postal code</label>
                            <input type="text" wire:model="data.postal_code" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">City</label>
                            <input type="text" wire:model="data.city" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">State/Region</label>
                            <input type="text" wire:model="data.state" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Country</label>
                            <select wire:model="data.country_code" class="mt-1 block w-full border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                                <option value="">—</option>
                                <option value="DE">Germany</option>
                                <option value="AT">Austria</option>
                                <option value="CH">Switzerland</option>
                                <option value="US">United States</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Save --}}
            <div class="p-4 sm:p-6">
                <button type="button"
                    wire:click="save"
                    wire:loading.attr="disabled"
                    class="px-4 py-2 bg-white dark:bg-gray-800 border border-indigo-300 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-sm font-medium hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    {{ __('account::profile.save') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Account Meta --}}
    <div class="border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-1 h-4 bg-gray-300 dark:bg-gray-600"></span>
                <h2 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    {{ __('account::profile.account_section') }}
                </h2>
            </div>
            <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed mb-4">
                {{ __('account::profile.account_section_desc') }}
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-account::readonly-field :label="__('account::profile.created')" :value="$profile['created_at'] ? \Carbon\Carbon::parse($profile['created_at'])->format('M j, Y') : null" />
                <x-account::readonly-field :label="__('account::profile.name')" :value="$profile['name'] ?: null" />
            </div>
        </div>
    </div>
</div>
