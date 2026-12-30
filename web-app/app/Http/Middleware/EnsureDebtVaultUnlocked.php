<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDebtVaultUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->debt_vault_password) {
            return redirect()->route('debts.lock');
        }

        $unlockedAt = $request->session()->get('debt_vault_unlocked_at');
        if (! $unlockedAt || (now()->timestamp - (int) $unlockedAt) > 300) {
            $request->session()->forget('debt_vault_unlocked_at');
            return redirect()->route('debts.lock');
        }

        // Refresh 5-minute sliding window
        $request->session()->put('debt_vault_unlocked_at', now()->timestamp);

        return $next($request);
    }
}
