<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\ReceiptStorageService;
use App\Services\RustFinanceClient;
use App\Services\WalletBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoiceController extends Controller
{
    public function parse(Request $request, RustFinanceClient $rust): JsonResponse
    {
        $data = $request->validate([
            'transcript' => ['required', 'string', 'max:500'],
            'speech_confidence' => ['nullable', 'numeric'],
        ]);

        $user = $request->user();
        $wallets = $user->wallets()->get(['id', 'name', 'type', 'is_default']);
        $defaultWallet = $wallets->firstWhere('is_default', true) ?? $wallets->first();

        $categories = $user->categories()->get(['id', 'name', 'type', 'keywords'])->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'type' => $c->type,
            'keywords' => $c->keywords ?? [],
        ])->values()->all();

        $res = $rust->parseVoice([
            'transcript' => $data['transcript'],
            'speech_confidence' => isset($data['speech_confidence']) ? (float) $data['speech_confidence'] : null,
            'categories' => $categories,
            'wallets' => $wallets->map(fn ($w) => [
                'id' => $w->id,
                'name' => $w->name,
                'type' => $w->type,
            ])->values()->all(),
            'default_wallet_id' => $defaultWallet?->id,
        ]);

        if (! $res['available']) {
            return response()->json(['ok' => false, 'error' => $res['error']], 503);
        }

        return response()->json([
            'ok' => true,
            'parsed' => $res['data'],
            'voice_auto_save' => (bool) $user->voice_auto_save,
        ]);
    }

    public function commit(
        Request $request,
        WalletBalanceService $balanceService,
        ReceiptStorageService $receiptService
    ): JsonResponse {
        $data = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'integer', 'min:1'],
            'wallet_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
            'raw_voice_transcript' => ['nullable', 'string', 'max:500'],
            'client_request_id' => ['required', 'string', 'max:64'],
            'receipt' => ['nullable', 'file', 'max:5120'],
        ]);

        $user = $request->user();

        $existing = Transaction::where('user_id', $user->id)
            ->where('client_request_id', $data['client_request_id'])
            ->first();
        if ($existing) {
            return response()->json(['ok' => true, 'transaction' => $existing, 'duplicate' => true]);
        }

        $wallet = Wallet::where('id', $data['wallet_id'])->where('user_id', $user->id)->firstOrFail();

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $receiptService->store($request->file('receipt'), $user->id);
        }

        $tx = DB::transaction(function () use ($user, $wallet, $data, $receiptPath, $balanceService) {
            $tx = Transaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'category_id' => $data['category_id'] ?? null,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'note' => $data['note'] ?? null,
                'receipt_path' => $receiptPath,
                'input_source' => 'voice',
                'raw_voice_transcript' => $data['raw_voice_transcript'] ?? null,
                'client_request_id' => $data['client_request_id'],
                'transacted_at' => now('Asia/Jakarta'),
            ]);

            $balanceService->recalculate($wallet);
            return $tx;
        });

        return response()->json(['ok' => true, 'transaction' => $tx]);
    }
}
