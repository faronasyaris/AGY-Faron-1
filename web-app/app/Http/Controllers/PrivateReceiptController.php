<?php

namespace App\Http\Controllers;

use App\Models\DebtPayment;
use App\Models\SavingsContribution;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateReceiptController extends Controller
{
    public function show(Request $request, string $type, int $id): StreamedResponse
    {
        $user = $request->user();
        $path = null;

        if ($type === 'transaction') {
            $tx = Transaction::findOrFail($id);
            if ($tx->user_id !== $user->id) {
                abort(403);
            }
            if ($tx->input_source === 'debt_sync') {
                $this->ensureVaultUnlocked($request);
            }
            $path = $tx->receipt_path;
        } elseif ($type === 'debt_payment') {
            $payment = DebtPayment::with('debt')->findOrFail($id);
            if (! $payment->debt || $payment->debt->user_id !== $user->id) {
                abort(403);
            }
            $this->ensureVaultUnlocked($request);
            $path = $payment->receipt_path;
        } elseif ($type === 'savings_contribution') {
            $contrib = SavingsContribution::with('savingsGoal')->findOrFail($id);
            if (! $contrib->savingsGoal || $contrib->savingsGoal->user_id !== $user->id) {
                abort(403);
            }
            $path = $contrib->receipt_path;
        } else {
            abort(404);
        }

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    protected function ensureVaultUnlocked(Request $request): void
    {
        $unlockedAt = $request->session()->get('debt_vault_unlocked_at');
        if (! $unlockedAt || (now()->timestamp - (int) $unlockedAt) > 300) {
            abort(403, 'Brankas Hutang terkunci.');
        }
    }
}
