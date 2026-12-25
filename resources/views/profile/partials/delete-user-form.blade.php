<section class="space-y-6">
    <header>
        <h2 class="text-lg font-bold text-blush-700 dark:text-blush-400">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-stone-800 dark:text-stone-100">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                @if ($user->has_password)
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                @else
                    {{ __('Semua datamu akan dihapus permanen. Ketik :email untuk melanjutkan.', ['email' => $user->email]) }}
                @endif
            </p>

            <div class="mt-6">
                @if ($user->has_password)
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                @else
                <x-input-label for="confirm_email" :value="__('Email')" class="sr-only" />
                <x-text-input id="confirm_email" name="confirm_email" type="email" class="mt-1 block w-3/4" autocomplete="off" placeholder="{{ __('Email') }}" />
                <x-input-error :messages="$errors->userDeletion->get('confirm_email')" class="mt-2" />
                @endif
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('Delete Account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
