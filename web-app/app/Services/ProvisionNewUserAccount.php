<?php

namespace App\Services;

use App\Models\Category;
use App\Models\User;
use App\Models\Wallet;

class ProvisionNewUserAccount
{
    public function handle(User $user): void
    {
        if ($user->wallets()->exists()) {
            return;
        }

        $wallets = [
            ['name' => 'Tunai', 'type' => 'cash', 'icon' => 'banknote', 'color_token' => 'emerald', 'is_default' => true, 'sort_order' => 1],
            ['name' => 'Bank BCA', 'type' => 'bank', 'icon' => 'landmark', 'color_token' => 'sky', 'is_default' => false, 'sort_order' => 2],
            ['name' => 'QRIS / E-Wallet', 'type' => 'ewallet', 'icon' => 'smartphone', 'color_token' => 'zinc', 'is_default' => false, 'sort_order' => 3],
        ];

        foreach ($wallets as $w) {
            Wallet::create(array_merge($w, [
                'user_id' => $user->id,
                'initial_balance' => 0,
                'current_balance' => 0,
            ]));
        }

        $categories = [
            ['name' => 'Makan & Minum', 'type' => 'expense', 'icon' => 'utensils', 'color_token' => 'rose', 'keywords' => ['makan', 'minum', 'kopi', 'ngopi', 'nasi', 'bakso', 'mie', 'jajan'], 'sort_order' => 1],
            ['name' => 'Transportasi', 'type' => 'expense', 'icon' => 'car', 'color_token' => 'amber', 'keywords' => ['gojek', 'grab', 'ojek', 'bensin', 'parkir', 'tol', 'tiket'], 'sort_order' => 2],
            ['name' => 'Belanja', 'type' => 'expense', 'icon' => 'shopping-bag', 'color_token' => 'zinc', 'keywords' => ['belanja', 'indomaret', 'alfamart', 'tokopedia', 'shopee'], 'sort_order' => 3],
            ['name' => 'Tagihan & Langganan', 'type' => 'expense', 'icon' => 'receipt', 'color_token' => 'rose', 'keywords' => ['listrik', 'air', 'internet', 'wifi', 'pulsa', 'paket', 'langganan'], 'sort_order' => 4],
            ['name' => 'Gaji', 'type' => 'income', 'icon' => 'briefcase', 'color_token' => 'emerald', 'keywords' => ['gaji', 'salary', 'upah'], 'sort_order' => 5],
            ['name' => 'Bonus & Freelance', 'type' => 'income', 'icon' => 'sparkles', 'color_token' => 'emerald', 'keywords' => ['bonus', 'thr', 'freelance', 'komisi', 'proyek'], 'sort_order' => 6],
        ];

        foreach ($categories as $c) {
            Category::create(array_merge($c, ['user_id' => $user->id]));
        }
    }
}
