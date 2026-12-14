<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600 dark:text-slate-400">
        {{ __('Du wurdest eingeladen. Vergib einen Namen und ein Passwort, um dein Konto einzurichten.') }}
    </div>

    <form method="POST" action="{{ route('einladung.registrieren', $token) }}">
        @csrf

        <!-- E-Mail (gesperrt) -->
        <div>
            <x-input-label for="email" value="E-Mail" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="$email" disabled />
        </div>

        <!-- Name -->
        <div class="mt-4">
            <x-input-label for="name" value="Name" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Passwort -->
        <div class="mt-4">
            <x-input-label for="password" value="Passwort" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Passwort bestätigen -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Passwort bestätigen" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                {{ __('Konto einrichten') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
