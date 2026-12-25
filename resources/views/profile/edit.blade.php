<x-app-layout>
    <x-slot name="title">{{ __('Profil') }}</x-slot>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-stone-800 dark:text-stone-200 leading-tight">
            {{ __('Profil Kamu') }} 👤
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-10 space-y-6">
            @if ($user->isDemo())
            <div class="p-4 sm:p-8 glass-card shadow-sm rounded-3xl">
                <h2 class="text-lg font-bold text-stone-800 dark:text-stone-100">{{ __('Ini akun demo') }}</h2>
                <p class="mt-1 max-w-xl text-sm text-stone-500 dark:text-stone-400">{{ __('Di akun sungguhan, halaman ini berisi foto profil, notifikasi Telegram, kata sandi, dan hapus akun.') }}</p>
            </div>
            @else
            <div class="p-4 sm:p-8 glass-card shadow-sm rounded-3xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div id="telegram" class="p-4 sm:p-8 glass-card shadow-sm rounded-3xl scroll-mt-24">
                <div class="max-w-xl">
                    @include('profile.partials.telegram-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 glass-card shadow-sm rounded-3xl">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 glass-card shadow-sm rounded-3xl border-blush-500/20">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
