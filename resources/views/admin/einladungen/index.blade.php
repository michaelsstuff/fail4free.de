<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Einladungen') }}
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
                <h3 class="font-medium text-gray-900 mb-4">{{ __('Neue Einladung verschicken') }}</h3>

                <form method="POST" action="{{ route('admin.einladungen.store') }}" class="flex items-start gap-4">
                    @csrf

                    <div class="flex-1">
                        <x-input-label for="email" value="E-Mail" />
                        <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <x-primary-button class="mt-6">
                        {{ __('Einladen') }}
                    </x-primary-button>
                </form>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">E-Mail</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Eingeladen von') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Läuft ab') }}</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($invites as $invite)
                            <tr>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $invite->email }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    @if ($invite->isAccepted())
                                        <span class="text-green-700">{{ __('Angenommen') }}</span>
                                    @elseif ($invite->isExpired())
                                        <span class="text-red-700">{{ __('Abgelaufen') }}</span>
                                    @else
                                        <span class="text-gray-700">{{ __('Offen') }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $invite->invitedBy->name }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $invite->expires_at->format('d.m.Y H:i') }}</td>
                                <td class="px-6 py-4 text-sm text-right whitespace-nowrap">
                                    @unless ($invite->isAccepted())
                                        <form method="POST" action="{{ route('admin.einladungen.resend', $invite) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-indigo-600 hover:text-indigo-900">{{ __('Erneut senden') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.einladungen.destroy', $invite) }}" class="inline ms-3"
                                            onsubmit="return confirm('{{ __('Einladung wirklich widerrufen?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900">{{ __('Widerrufen') }}</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-sm text-gray-500 text-center">
                                    {{ __('Noch keine Einladungen verschickt.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
