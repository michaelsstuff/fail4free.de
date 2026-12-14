<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-slate-100 leading-tight">
            {{ __('Start') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-8">

            <section>
                <h3 class="text-sm font-medium text-gray-500 dark:text-slate-400 uppercase tracking-wide mb-3">{{ __('Verbindungen') }}</h3>

                @if ($links->isEmpty())
                    <div class="bg-white dark:bg-slate-900 dark:border dark:border-slate-800 shadow-sm sm:rounded-lg p-6 text-sm text-gray-500 dark:text-slate-400">
                        {{ __('Noch keine Verbindungen hinterlegt.') }}
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($links as $link)
                            <div class="bg-white dark:bg-slate-900 shadow-sm border border-gray-200/70 dark:border-slate-800 sm:rounded-lg p-4">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <span class="text-xs font-medium uppercase tracking-wide text-gray-400 dark:text-slate-500">{{ $link->typeLabel() }}</span>
                                        <p class="font-medium text-gray-900 dark:text-slate-100">{{ $link->label }}</p>
                                    </div>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-2">
                                    @if ($link->type === 'discord')
                                        <a href="{{ $link->value }}" target="_blank" rel="noopener"
                                            class="text-sm text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300 truncate">
                                            {{ $link->value }}
                                        </a>
                                    @else
                                        <span class="text-sm text-gray-600 dark:text-slate-300 truncate">{{ $link->value }}</span>
                                        <x-copy-button :text="$link->value" />
                                    @endif
                                </div>

                                @if ($link->note)
                                    <p class="mt-1 text-xs text-gray-400 dark:text-slate-500">{{ $link->note }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section>
                <h3 class="text-sm font-medium text-gray-500 dark:text-slate-400 uppercase tracking-wide mb-3">{{ __('Server') }}</h3>

                @if ($gameServersByGame->isEmpty())
                    <div class="bg-white dark:bg-slate-900 dark:border dark:border-slate-800 shadow-sm sm:rounded-lg p-6 text-sm text-gray-500 dark:text-slate-400">
                        {{ __('Aktuell keine Server online.') }}
                    </div>
                @else
                    <div class="space-y-6">
                        @foreach ($gameServersByGame as $game => $servers)
                            <div>
                                <h4 class="font-medium text-gray-700 dark:text-slate-300 mb-2">{{ $game }}</h4>

                                <div class="bg-white dark:bg-slate-900 dark:border dark:border-slate-800 shadow-sm sm:rounded-lg divide-y divide-gray-200 dark:divide-slate-800">
                                    @foreach ($servers as $server)
                                        <div class="p-4 flex flex-wrap items-center justify-between gap-4" x-data="{ revealed: false }">
                                            <div>
                                                <p class="font-medium text-gray-900 dark:text-slate-100">{{ $server->name }}</p>
                                                @if ($server->description)
                                                    <p class="text-sm text-gray-500 dark:text-slate-400">{{ $server->description }}</p>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center gap-6 text-sm">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-mono text-gray-700 dark:text-slate-300">{{ $server->host }}@if($server->port):{{ $server->port }}@endif</span>
                                                    <x-copy-button :text="$server->host.($server->port ? ':'.$server->port : '')" />
                                                </div>

                                                @if ($server->password)
                                                    <div class="flex items-center gap-2">
                                                        <span x-show="! revealed" class="font-mono text-gray-400 dark:text-slate-500">••••••••</span>
                                                        <span x-show="revealed" x-cloak class="font-mono text-gray-700 dark:text-slate-200">{{ $server->password }}</span>
                                                        <button type="button" x-on:click="revealed = ! revealed" class="text-xs font-medium text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300">
                                                            <span x-show="! revealed">{{ __('Zeigen') }}</span>
                                                            <span x-show="revealed" x-cloak>{{ __('Verbergen') }}</span>
                                                        </button>
                                                        <x-copy-button :text="$server->password" />
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

        </div>
    </div>
</x-app-layout>
