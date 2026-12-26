<x-app-layout>
    <x-slot name="title">{{ __('Profil') }}</x-slot>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-stone-900 dark:text-white">
            {{ __('Profil Kamu') }}
        </h1>
    </x-slot>

    <div class="py-8">
        <div class="page">
            @if ($user->isDemo())
            <div class="p-4 sm:p-8 panel">
                <h2 class="text-lg font-bold text-stone-800 dark:text-stone-100">{{ __('Ini akun demo') }}</h2>
                <p class="mt-1 max-w-xl text-sm text-stone-500 dark:text-stone-400">{{ __('Di akun sungguhan, halaman ini berisi foto profil, notifikasi Telegram, kata sandi, dan hapus akun.') }}</p>
            </div>
            @else
            {{-- Dua kolom di layar lebar, supaya sisi kanannya tidak kosong --}}
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
            <div class="space-y-6">
            <div class="p-4 sm:p-8 panel">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div id="telegram" class="p-4 sm:p-8 panel scroll-mt-24">
                <div class="max-w-xl">
                    @include('profile.partials.telegram-form')
                </div>
            </div>

            </div>
            <div class="space-y-6">
            <div class="p-4 sm:p-8 panel">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 panel border-blush-500/20">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
            </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
