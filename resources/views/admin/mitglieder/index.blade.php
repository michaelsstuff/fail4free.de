<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-slate-100 leading-tight">
            {{ __('Mitglieder') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 dark:bg-green-950/60 dark:border dark:border-green-900 px-4 py-3 text-sm text-green-700 dark:text-green-300">
                    {{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 dark:bg-red-950/60 dark:border dark:border-red-900 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white dark:bg-slate-900 dark:border dark:border-slate-800 overflow-hidden shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-slate-800">
                    <thead class="bg-gray-50 dark:bg-slate-800/60">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-400 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-400 uppercase">E-Mail</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-400 uppercase">Admin</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-slate-400 uppercase">Aktiv</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-slate-800">
                        @foreach ($members as $member)
                            <tr>
                                <td class="px-6 py-4 text-sm text-gray-900 dark:text-slate-100">{{ $member->name }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500 dark:text-slate-400">{{ $member->email }}</td>

                                @if ($member->is(auth()->user()))
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-slate-400">{{ $member->is_admin ? __('Ja') : __('Nein') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-slate-400">{{ $member->is_active ? __('Ja') : __('Nein') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-400 dark:text-slate-500 text-right">{{ __('(du selbst)') }}</td>
                                @else
                                    <form method="POST" action="{{ route('admin.mitglieder.update', $member) }}" class="contents">
                                        @csrf
                                        @method('PATCH')
                                        <td class="px-6 py-4 text-sm">
                                            <input type="checkbox" name="is_admin" value="1" @checked($member->is_admin)
                                                onchange="this.form.requestSubmit()"
                                                class="rounded border-gray-300 dark:border-slate-700 dark:bg-slate-800 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-offset-slate-900">
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <input type="checkbox" name="is_active" value="1" @checked($member->is_active)
                                                onchange="this.form.requestSubmit()"
                                                class="rounded border-gray-300 dark:border-slate-700 dark:bg-slate-800 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:focus:ring-offset-slate-900">
                                        </td>
                                        <td class="px-6 py-4 text-sm text-right text-gray-400 dark:text-slate-500">{{ __('speichert automatisch') }}</td>
                                    </form>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
