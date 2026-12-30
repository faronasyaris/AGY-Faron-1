<x-app-layout title="Brankas Hutang · Cakeku">
    <div x-data="{ showForgot: false }" class="px-6 py-12 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-14 h-14 rounded-2xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 flex items-center justify-center mx-auto">
                <x-icon :name="$hasVaultPassword ? 'lock' : 'shield-plus'" class="w-6 h-6" />
            </div>
            <h1 class="text-xl font-bold tracking-[-0.02em]">
                {{ $hasVaultPassword ? 'Masukkan Password Brankas' : 'Buat Password Brankas' }}
            </h1>
            <p class="text-xs text-zinc-600 dark:text-zinc-400">
                {{ $hasVaultPassword
                    ? 'Brankas terkunci. Masukkan password brankas yang sudah Anda buat untuk membukanya.'
                    : 'Anda belum memiliki password brankas. Buat password baru terlebih dahulu sebelum mencatat hutang dan piutang.' }}
            </p>
        </div>

        <form method="POST" action="{{ route('debts.unlock') }}" class="bg-white dark:bg-zinc-900 p-5 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90 space-y-4">
            @csrf
            <div>
                <label for="vault-pass" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">
                    {{ $hasVaultPassword ? 'Password Brankas' : 'Password Brankas Baru (min. 4 karakter)' }}
                </label>
                <input id="vault-pass" type="password" name="vault_password" required minlength="{{ $hasVaultPassword ? 1 : 4 }}" autofocus class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
            </div>
            @if(!$hasVaultPassword)
                <div>
                    <label for="vault-pass-confirm" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Konfirmasi Password Brankas</label>
                    <input id="vault-pass-confirm" type="password" name="vault_password_confirmation" required minlength="4" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
            @endif
            <x-button type="submit" class="w-full">{{ $hasVaultPassword ? 'Buka Brankas' : 'Simpan & Buka Brankas' }}</x-button>
        </form>

        @if($hasVaultPassword)
            <div class="text-center">
                <button type="button" @click="showForgot = !showForgot" class="min-h-[44px] px-4 text-xs font-medium text-zinc-600 dark:text-zinc-400 underline underline-offset-4">
                    Lupa Password Brankas?
                </button>
            </div>

            <form x-show="showForgot" x-cloak x-transition method="POST" action="{{ route('debts.reset-password') }}" class="bg-white dark:bg-zinc-900 p-5 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90 space-y-3">
                @csrf
                <p class="text-xs text-zinc-600 dark:text-zinc-400">Verifikasi dengan Password Login akun Anda untuk mereset Password Brankas.</p>
                <div>
                    <label for="reset-login-pw" class="block text-xs font-medium mb-1">Password Login Akun</label>
                    <input id="reset-login-pw" type="password" name="login_password" required class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div>
                    <label for="reset-vault-pw" class="block text-xs font-medium mb-1">Password Brankas Baru</label>
                    <input id="reset-vault-pw" type="password" name="new_vault_password" required minlength="4" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div>
                    <label for="reset-vault-pw-c" class="block text-xs font-medium mb-1">Konfirmasi Password Brankas Baru</label>
                    <input id="reset-vault-pw-c" type="password" name="new_vault_password_confirmation" required minlength="4" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <x-button type="submit" variant="secondary" class="w-full">Reset Password Brankas</x-button>
            </form>
        @endif
    </div>
</x-app-layout>
