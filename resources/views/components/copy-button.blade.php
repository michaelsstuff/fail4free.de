@props(['text'])

<button type="button"
    x-data="{ copied: false }"
    x-on:click="navigator.clipboard.writeText(@js($text)); copied = true; setTimeout(() => copied = false, 1500)"
    {{ $attributes->merge(['class' => 'text-xs font-medium text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300 whitespace-nowrap']) }}
>
    <span x-show="! copied">{{ __('Kopieren') }}</span>
    <span x-show="copied" x-cloak>{{ __('Kopiert!') }}</span>
</button>
