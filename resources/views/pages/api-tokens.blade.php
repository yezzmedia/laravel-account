@php
    $tokens = $pageData['tokens'] ?? [];
    $canCreate = (bool) ($pageData['can_create'] ?? false);

    $tokenIcon = function (array $token): string {
        $abilities = (array) ($token['abilities'] ?? []);
        if (in_array('*', $abilities, true)) return 'key';
        if (count($abilities) === 0) return 'key';
        return 'lock';
    };

    $tokenAbilitiesLabel = function (array $token): string {
        $abilities = (array) ($token['abilities'] ?? []);
        if (in_array('*', $abilities, true)) return __('account.api_tokens.full_access');
        if (count($abilities) === 0) return __('account.api_tokens.no_scopes');
        return implode(', ', array_slice($abilities, 0, 3)) . (count($abilities) > 3 ? '…' : '');
    };
@endphp

<div class="space-y-6">
    {{-- Hero --}}
    <x-account::page-header
        :title="$pageTitle ?? __('account.pages.api_tokens.title')"
        :subtitle="$pageDescription ?? __('account.pages.api_tokens.description')"
    >
        <x-slot:icon>
            <x-account::icon name="key" class="h-5 w-5" />
        </x-slot:icon>
        <x-slot:badges>
            <x-account::badge class="bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                <x-account::icon name="key" class="mr-1 h-3 w-3" />
                {{ count($tokens) }} {{ count($tokens) === 1 ? __('account.api_tokens.token') : __('account.api_tokens.tokens') }}
            </x-account::badge>
        </x-slot:badges>

        <x-slot:meta>
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($canCreate)
                    <x-account::badge class="bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                        <x-account::icon name="check" class="mr-1 h-3 w-3" />
                        {{ __('account.api_tokens.sanctum_active') }}
                    </x-account::badge>
                @else
                    <x-account::badge class="bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                        <x-account::icon name="x" class="mr-1 h-3 w-3" />
                        {{ __('account.api_tokens.sanctum_unavailable') }}
                    </x-account::badge>
                @endif
                @foreach ($tokens as $token)
                    @php $label = $tokenAbilitiesLabel($token); @endphp
                    @                    if ($label !== __('account.api_tokens.full_access'))
                        <x-account::badge class="bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                            <x-account::icon name="lock" class="mr-1 h-3 w-3" />
                            {{ __('account.api_tokens.scoped') }}
                        </x-account::badge>
                        @break
                    @endif
                @endforeach
            </div>
        </x-slot:meta>

        <x-slot:actions>
            @if (! $showCreateForm)
                <button
                    type="button"
                    wire:click="openCreateForm"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-blue-700"
                >
                    <x-account::icon name="plus" class="h-3.5 w-3.5" />
                    {{ __('account.api_tokens.new_token') }}
                </button>
            @endif
        </x-slot:actions>
    </x-account::page-header>

    {{-- Created token display --}}
    @if ($newToken)
        <x-account::account-card>
            <div class="p-4 sm:p-6">
                <div class="flex items-start gap-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 dark:bg-amber-900/20">
                        <x-account::icon name="warning" class="h-4 w-4 text-amber-500" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('account.api_tokens.created_heading', ['name' => $newToken['name']]) }}
                        </h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('account.api_tokens.created_warning') }}
                        </p>
                        <div class="mt-3">
                            <div class="rounded-lg bg-gray-50 p-3 font-mono text-xs text-gray-900 break-all ring-1 ring-gray-200 dark:bg-gray-900/50 dark:ring-gray-700 dark:text-gray-100">
                                {{ $newToken['plain_text'] }}
                            </div>
                        </div>
                        <div class="mt-3 flex items-center gap-2">
                            <button
                                type="button"
                                x-data="{}"
                                x-on:click="
                                    navigator.clipboard?.writeText($root.closest('.p-4').querySelector('.break-all').textContent.trim())
                                    $el.textContent = 'Copied!'
                                    setTimeout(() => $el.textContent = 'Copy to clipboard', 2000)
                                "
                                class="rounded-lg bg-white px-3 py-1.5 text-xs font-medium text-gray-700 ring-1 ring-gray-300 transition hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-600 dark:hover:bg-gray-700"
                            >
                                {{ __('account.ui.copy_clipboard') }}
                            </button>
                            <button
                                type="button"
                                wire:click="$set('newToken', null)"
                                class="rounded-lg bg-white px-3 py-1.5 text-xs font-medium text-gray-700 ring-1 ring-gray-300 transition hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-600 dark:hover:bg-gray-700"
                            >
                                {{ __('account.ui.dismiss') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </x-account::account-card>
    @endif

    {{-- Create token form --}}
    @if ($showCreateForm)
        <x-account::account-card>
            <div class="p-4 sm:p-6">
                <x-account::section-header title="{{ __('account.api_tokens.create_section') }}" description="{{ __('account.api_tokens.create_section_desc') }}" />

                <form wire:submit="createToken" class="mt-4 space-y-4">
                    <div>
                            <label for="tokenName" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('account.api_tokens.token_name') }}</label>
                        <input
                            id="tokenName"
                            type="text"
                            wire:model="tokenName"
                            placeholder="{{ __('account.api_tokens.token_name_placeholder') }}"
                            class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400"
                        />
                        @error('tokenName')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('account.api_tokens.abilities') }}</span>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ __('account.api_tokens.abilities_desc') }}</p>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @php
                                $abilityOptions = [
                                    '*' => __('account.api_tokens.ability_full_access'),
                                    'read' => __('account.api_tokens.ability_read'),
                                    'write' => __('account.api_tokens.ability_write'),
                                    'create' => __('account.api_tokens.ability_create'),
                                    'update' => __('account.api_tokens.ability_update'),
                                    'delete' => __('account.api_tokens.ability_delete'),
                                ];
                            @endphp
                            @foreach ($abilityOptions as $value => $label)
                                <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm cursor-pointer hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">
                                    <input
                                        type="checkbox"
                                        value="{{ $value }}"
                                        wire:model="tokenAbilities"
                                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600"
                                    />
                                    <span class="text-gray-700 dark:text-gray-300">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('tokenAbilities')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700"
                        >
                            <x-account::icon name="key" class="h-4 w-4" />
                            {{ __('account.api_tokens.create_token') }}
                        </button>
                        <button
                            type="button"
                            wire:click="cancelCreate"
                            class="rounded-lg bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 transition hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-600 dark:hover:bg-gray-700"
                        >
                            {{ __('account.ui.cancel') }}
                        </button>
                    </div>
                </form>
            </div>
        </x-account::account-card>
    @endif

    {{-- Tokens List --}}
    @if (count($tokens) > 0)
        <x-account::account-card>
            <div class="p-4 sm:p-6">
                <x-account::section-header title="{{ __('account.api_tokens.your_tokens') }}" description="{{ __('account.api_tokens.your_tokens_desc') }}" />

                <div class="mt-4 divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($tokens as $token)
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-900/20">
                                    <x-account::icon :name="$tokenIcon($token)" class="h-4 w-4 text-blue-500" />
                                </div>
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $token['name'] }}</div>
                                    <div class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                                        <span>{{ $tokenAbilitiesLabel($token) }}</span>
                                        <span>·</span>
                                        @if (! empty($token['last_used_at']))
                                            <span>{{ __('account.api_tokens.last_used', ['date' => $token['last_used_at']]) }}</span>
                                        @else
                                            <span>{{ __('account.api_tokens.never_used') }}</span>
                                        @endif
                                        <span>·</span>
                                        <span>{{ __('account.api_tokens.created_at', ['date' => $token['created_at'] ?? '']) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-account::badge class="bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                    <x-account::icon name="check" class="mr-1 h-3 w-3" />
                                    {{ __('account.ui.active') }}
                                </x-account::badge>
                                <button
                                    type="button"
                                    wire:click="revokeToken({{ $token['id'] }})"
                                    wire:confirm="Are you sure you want to revoke this token? Any applications using it will immediately lose access."
                                    class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-900/20"
                                >
                                    <x-account::icon name="trash" class="h-3.5 w-3.5" />
                                    {{ __('account.api_tokens.revoke') }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-account::account-card>
    @else
        <x-account::empty-state
            title="{{ __('account.empty.api_tokens.title') }}"
            description="{{ __('account.empty.api_tokens.description') }}"
        >
            <x-slot:icon>
                <x-account::icon name="key" class="h-8 w-8" />
            </x-slot:icon>
        </x-account::empty-state>
    @endif
</div>
