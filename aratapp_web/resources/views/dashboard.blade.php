<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white dark:text-white leading-tight">
            {{ __('Kezdőlap') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-yellow-100 dark:bg-yellow-100 overflow-hidden shadow-xl sm:rounded-lg">
                <!-- <x-welcome /> -->
            </div>
        </div>
    </div>
</x-app-layout>
