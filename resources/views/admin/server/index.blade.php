<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Server') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium text-gray-900 mb-4">{{ __('Neuer Server') }}</h3>

                <form method="POST" action="{{ route('admin.server.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @csrf

                    <div>
                        <x-input-label for="name" value="Name" />
                        <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="game" value="Spiel" />
                        <x-text-input id="game" class="block mt-1 w-full" type="text" name="game" required />
                        <x-input-error :messages="$errors->get('game')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="host" value="Host" />
                        <x-text-input id="host" class="block mt-1 w-full" type="text" name="host" required />
                        <x-input-error :messages="$errors->get('host')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="port" value="Port" />
                        <x-text-input id="port" class="block mt-1 w-full" type="number" name="port" />
                        <x-input-error :messages="$errors->get('port')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="password" value="Passwort" />
                        <x-text-input id="password" class="block mt-1 w-full" type="text" name="password" />
                    </div>

                    <div class="flex items-center gap-2 mt-6">
                        <input id="is_active" type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300 text-indigo-600 shadow-sm">
                        <label for="is_active" class="text-sm text-gray-700">{{ __('Aktiv (auf /start sichtbar)') }}</label>
                    </div>

                    <div class="sm:col-span-3">
                        <x-input-label for="description" value="Beschreibung" />
                        <textarea id="description" name="description" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
                    </div>

                    <div class="sm:col-span-3">
                        <x-input-label for="notes" value="Interne Notizen" />
                        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
                    </div>

                    <div class="sm:col-span-3">
                        <x-primary-button>{{ __('Anlegen') }}</x-primary-button>
                    </div>
                </form>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg divide-y divide-gray-200">
                @forelse ($gameServers as $server)
                    <div class="p-4" x-data="{ editing: false }">
                        <div class="flex items-center justify-between" x-show="! editing">
                            <div>
                                <span class="text-xs uppercase text-gray-400">{{ $server->game }}</span>
                                @unless ($server->is_active)
                                    <span class="text-xs uppercase text-red-500 ms-2">{{ __('inaktiv') }}</span>
                                @endunless
                                <p class="font-medium text-gray-900">{{ $server->name }}</p>
                                <p class="text-sm text-gray-500">{{ $server->host }}@if($server->port):{{ $server->port }}@endif</p>
                            </div>
                            <div class="space-x-3 text-sm">
                                <button type="button" x-on:click="editing = true" class="text-indigo-600 hover:text-indigo-900">{{ __('Bearbeiten') }}</button>
                                <form method="POST" action="{{ route('admin.server.destroy', $server) }}" class="inline"
                                    onsubmit="return confirm('{{ __('Server wirklich löschen?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900">{{ __('Löschen') }}</button>
                                </form>
                            </div>
                        </div>

                        <form x-show="editing" method="POST" action="{{ route('admin.server.update', $server) }}"
                            class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            @csrf
                            @method('PATCH')

                            <div>
                                <x-input-label value="Name" />
                                <x-text-input class="block mt-1 w-full" type="text" name="name" :value="$server->name" required />
                            </div>

                            <div>
                                <x-input-label value="Spiel" />
                                <x-text-input class="block mt-1 w-full" type="text" name="game" :value="$server->game" required />
                            </div>

                            <div>
                                <x-input-label value="Host" />
                                <x-text-input class="block mt-1 w-full" type="text" name="host" :value="$server->host" required />
                            </div>

                            <div>
                                <x-input-label value="Port" />
                                <x-text-input class="block mt-1 w-full" type="number" name="port" :value="$server->port" />
                            </div>

                            <div>
                                <x-input-label value="Passwort" />
                                <x-text-input class="block mt-1 w-full" type="text" name="password" :value="$server->password" />
                            </div>

                            <div class="flex items-center gap-2 mt-6">
                                <input type="checkbox" name="is_active" value="1" @checked($server->is_active) class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                <label class="text-sm text-gray-700">{{ __('Aktiv (auf /start sichtbar)') }}</label>
                            </div>

                            <div class="sm:col-span-3">
                                <x-input-label value="Beschreibung" />
                                <textarea name="description" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ $server->description }}</textarea>
                            </div>

                            <div class="sm:col-span-3">
                                <x-input-label value="Interne Notizen" />
                                <textarea name="notes" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ $server->notes }}</textarea>
                            </div>

                            <div class="sm:col-span-3 space-x-3">
                                <x-primary-button>{{ __('Speichern') }}</x-primary-button>
                                <x-secondary-button type="button" x-on:click="editing = false">{{ __('Abbrechen') }}</x-secondary-button>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="p-6 text-sm text-gray-500 text-center">
                        {{ __('Noch keine Server angelegt.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
