<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Verbindungen') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium text-gray-900 mb-4">{{ __('Neue Verbindung') }}</h3>

                <form method="POST" action="{{ route('admin.verbindungen.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                    @csrf

                    <div>
                        <x-input-label for="type" value="Typ" />
                        <select id="type" name="type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="teamspeak">TeamSpeak</option>
                            <option value="discord">Discord</option>
                            <option value="other">Sonstiges</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="label" value="Label" />
                        <x-text-input id="label" class="block mt-1 w-full" type="text" name="label" required />
                    </div>

                    <div>
                        <x-input-label for="value" value="Wert (Adresse/URL)" />
                        <x-text-input id="value" class="block mt-1 w-full" type="text" name="value" required />
                    </div>

                    <div class="flex items-end gap-4">
                        <div class="flex-1">
                            <x-input-label for="note" value="Notiz" />
                            <x-text-input id="note" class="block mt-1 w-full" type="text" name="note" />
                        </div>
                        <x-primary-button>{{ __('Anlegen') }}</x-primary-button>
                    </div>
                </form>
                <x-input-error :messages="$errors->get('type')" class="mt-2" />
                <x-input-error :messages="$errors->get('label')" class="mt-2" />
                <x-input-error :messages="$errors->get('value')" class="mt-2" />
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg divide-y divide-gray-200">
                @forelse ($links as $link)
                    <div class="p-4" x-data="{ editing: false }">
                        <div class="flex items-center justify-between" x-show="! editing">
                            <div>
                                <span class="text-xs uppercase text-gray-400">{{ $link->typeLabel() }}</span>
                                <p class="font-medium text-gray-900">{{ $link->label }}</p>
                                <p class="text-sm text-gray-500">{{ $link->value }}</p>
                                @if ($link->note)
                                    <p class="text-sm text-gray-400">{{ $link->note }}</p>
                                @endif
                            </div>
                            <div class="space-x-3 text-sm">
                                <button type="button" x-on:click="editing = true" class="text-indigo-600 hover:text-indigo-900">{{ __('Bearbeiten') }}</button>
                                <form method="POST" action="{{ route('admin.verbindungen.destroy', $link) }}" class="inline"
                                    onsubmit="return confirm('{{ __('Verbindung wirklich löschen?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900">{{ __('Löschen') }}</button>
                                </form>
                            </div>
                        </div>

                        <form x-show="editing" method="POST" action="{{ route('admin.verbindungen.update', $link) }}"
                            class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                            @csrf
                            @method('PATCH')

                            <div>
                                <x-input-label value="Typ" />
                                <select name="type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="teamspeak" @selected($link->type === 'teamspeak')>TeamSpeak</option>
                                    <option value="discord" @selected($link->type === 'discord')>Discord</option>
                                    <option value="other" @selected($link->type === 'other')>Sonstiges</option>
                                </select>
                            </div>

                            <div>
                                <x-input-label value="Label" />
                                <x-text-input class="block mt-1 w-full" type="text" name="label" :value="$link->label" required />
                            </div>

                            <div>
                                <x-input-label value="Wert" />
                                <x-text-input class="block mt-1 w-full" type="text" name="value" :value="$link->value" required />
                            </div>

                            <div class="flex items-end gap-2">
                                <div class="flex-1">
                                    <x-input-label value="Notiz" />
                                    <x-text-input class="block mt-1 w-full" type="text" name="note" :value="$link->note" />
                                </div>
                                <x-primary-button>{{ __('Speichern') }}</x-primary-button>
                                <x-secondary-button type="button" x-on:click="editing = false">{{ __('Abbrechen') }}</x-secondary-button>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="p-6 text-sm text-gray-500 text-center">
                        {{ __('Noch keine Verbindungen angelegt.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
