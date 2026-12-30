<?php

namespace Tests\Feature;

use App\Models\Debt;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ProvisionNewUserAccount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CakekuSecurityAndFinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_starts_clean_with_zero_dummy_data(): void
    {
        $this->assertEquals(1, User::count());
        $this->assertEquals(0, Transaction::count());
        $this->assertEquals(0, Debt::count());
        $this->assertEquals(0, SavingsGoal::count());

        $admin = User::where('username', 'admin-')->firstOrFail();
        $this->assertEquals(0, $admin->wallets()->sum('current_balance'));
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Rp.0');
    }

    public function test_admin_can_login_with_exact_seeded_credentials(): void
    {
        $response = $this->post('/login', [
            'username' => 'admin-',
            'password' => 'hayamwuruk12',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_admin_reset_password_invalidates_user_sessions_and_forces_password_change(): void
    {
        $admin = User::where('username', 'admin-')->firstOrFail();
        $user = User::create([
            'name' => 'Test User',
            'username' => 'testuser',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'active',
        ]);

        // Simulate active session for user
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);

        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);

        $this->actingAs($admin)
            ->post("/admin/users/{$user->id}/reset-password", [
                'new_password' => 'resetpass123',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $user->refresh();
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check('resetpass123', $user->password));
    }

    public function test_zero_leakage_admin_gets_403_on_other_user_financial_data_and_receipts(): void
    {
        Storage::fake('local');
        $admin = User::where('username', 'admin-')->firstOrFail();
        $user = User::create([
            'name' => 'Siti',
            'username' => 'siti',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'status' => 'active',
        ]);
        (new ProvisionNewUserAccount())->handle($user);

        $wallet = $user->wallets()->firstOrFail();
        $file = UploadedFile::fake()->image('struk.jpg', 200, 200);
        $path = $file->store("receipts/{$user->id}", 'local');

        $tx = Transaction::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'type' => 'expense',
            'amount' => 50000,
            'note' => 'Rahasia Siti',
            'receipt_path' => $path,
            'input_source' => 'manual',
            'transacted_at' => now('Asia/Jakarta'),
        ]);

        // Admin must get 403 on Siti's transaction, wallet, and private receipt
        $this->actingAs($admin)->delete("/transactions/{$tx->id}")->assertForbidden();
        $this->actingAs($admin)->post("/wallets/{$wallet->id}/initial-balance", ['initial_balance' => 999])->assertForbidden();
        $this->actingAs($admin)->get("/receipts/transaction/{$tx->id}")->assertForbidden();
    }

    public function test_idempotency_and_deterministic_wallet_balance_recalculation(): void
    {
        $user = User::where('username', 'admin-')->firstOrFail();
        $wallets = $user->wallets()->get();
        $w1 = $wallets[0];
        $w2 = $wallets[1];

        $initial1 = $w1->current_balance;
        $initial2 = $w2->current_balance;
        $reqId = Str::uuid()->toString();

        // First submit
        $this->actingAs($user)->post('/transactions', [
            'type' => 'expense',
            'amount' => 25000,
            'wallet_id' => $w1->id,
            'note' => 'Kopi',
            'client_request_id' => $reqId,
        ])->assertRedirect();

        // Duplicate submit with same client_request_id
        $this->actingAs($user)->post('/transactions', [
            'type' => 'expense',
            'amount' => 25000,
            'wallet_id' => $w1->id,
            'note' => 'Kopi',
            'client_request_id' => $reqId,
        ])->assertRedirect();

        $w1->refresh();
        $this->assertEquals($initial1 - 25000, $w1->current_balance);

        // Inter-wallet transfer
        $this->actingAs($user)->post('/wallets/transfer', [
            'wallet_id' => $w1->id,
            'destination_wallet_id' => $w2->id,
            'amount' => 10000,
            'client_request_id' => Str::uuid()->toString(),
        ])->assertRedirect();

        $w1->refresh();
        $w2->refresh();
        $this->assertEquals($initial1 - 35000, $w1->current_balance);
        $this->assertEquals($initial2 + 10000, $w2->current_balance);
    }

    public function test_debt_vault_setup_unlock_masked_sync_and_login_password_reset(): void
    {
        $user = User::where('username', 'admin-')->firstOrFail();
        $wallet = $user->wallets()->firstOrFail();

        // 1. Not created yet -> /debts redirects to /debts/lock showing "Buat Password Brankas"
        $this->actingAs($user)->get('/debts')->assertRedirect('/debts/lock');
        $this->actingAs($user)->get('/debts/lock')
            ->assertOk()
            ->assertSee('Buat Password Brankas')
            ->assertSee('Konfirmasi Password Brankas');

        // Validation: mismatched confirmation fails
        $this->actingAs($user)->post('/debts/unlock', [
            'vault_password' => '1234',
            'vault_password_confirmation' => '9999',
        ])->assertSessionHasErrors('vault_password');

        // 2. Setup vault password succeeds & unlocks
        $this->actingAs($user)->post('/debts/unlock', [
            'vault_password' => '1234',
            'vault_password_confirmation' => '1234',
        ])->assertRedirect('/debts');

        // Already unlocked -> /debts/lock redirects directly to /debts
        $this->actingAs($user)->get('/debts/lock')->assertRedirect('/debts');

        // 3. Lock vault -> /debts/lock now asks for existing password (no confirmation input)
        $this->actingAs($user)->post('/debts/lock-now')->assertRedirect('/debts/lock');
        $this->actingAs($user)->get('/debts/lock')
            ->assertOk()
            ->assertSee('Masukkan Password Brankas')
            ->assertDontSee('name="vault_password_confirmation"', false);

        // Wrong password fails
        $this->actingAs($user)->post('/debts/unlock', [
            'vault_password' => 'wrong',
        ])->assertSessionHasErrors('vault_password');

        // Right password unlocks
        $this->actingAs($user)->post('/debts/unlock', [
            'vault_password' => '1234',
        ])->assertRedirect('/debts');

        // 4. Create debt & pay with sync_wallet
        $debt = Debt::create([
            'user_id' => $user->id,
            'type' => 'payable',
            'counterparty_name' => 'Pak Joko',
            'total_amount' => 200000,
            'installment_period' => 'monthly',
            'total_installments' => 2,
        ]);

        $this->actingAs($user)->post("/debts/{$debt->id}/pay", [
            'amount' => 100000,
            'sync_wallet' => 1,
            'wallet_id' => $wallet->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'input_source' => 'debt_sync',
            'note' => 'Mutasi Brankas',
        ]);

        // 5. Reset vault password using user's login password
        $this->actingAs($user)->post('/debts/reset-vault-password', [
            'login_password' => 'hayamwuruk12',
            'new_vault_password' => '5678',
            'new_vault_password_confirmation' => '5678',
        ])->assertRedirect('/debts');

        $user->refresh();
        $this->assertTrue(Hash::check('5678', $user->debt_vault_password));
    }

    public function test_savings_goal_contribution_updates_goal_and_wallet(): void
    {
        $user = User::where('username', 'admin-')->firstOrFail();
        $wallet = $user->wallets()->firstOrFail();
        $beforeBalance = $wallet->current_balance;

        $goal = SavingsGoal::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'name' => 'Dana Darurat',
            'target_amount' => 1000000,
        ]);

        $this->actingAs($user)->post("/goals/{$goal->id}/contribute", [
            'type' => 'deposit',
            'amount' => 100000,
            'sync_wallet' => 1,
            'wallet_id' => $wallet->id,
        ])->assertRedirect();

        $goal->refresh();
        $wallet->refresh();
        $this->assertEquals(100000, $goal->current_amount);
        $this->assertEquals($beforeBalance - 100000, $wallet->current_balance);
    }

    public function test_all_pages_render_without_errors_and_enforce_privacy_masking(): void
    {
        $this->get('/login')->assertOk()->assertSee('Cakeku');
        $this->get('/register')->assertOk()->assertSee('Buat Akun Cakeku');

        $pending = User::create([
            'name' => 'Pending User',
            'username' => 'pendinguser',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'status' => 'pending',
        ]);
        $this->actingAs($pending)->get('/account/status')->assertOk()->assertSee('Menunggu Persetujuan Admin');

        $activeUser = User::create([
            'name' => 'Rina',
            'username' => 'rina',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'status' => 'active',
        ]);
        (new ProvisionNewUserAccount())->handle($activeUser);

        // Non-admin gets 403 on /admin/users
        $this->actingAs($activeUser)->get('/admin/users')->assertForbidden();

        $admin = User::where('username', 'admin-')->firstOrFail();
        $wallet = $admin->wallets()->firstOrFail();

        // Create a debt & masked sync transaction
        Debt::create([
            'user_id' => $admin->id,
            'type' => 'payable',
            'counterparty_name' => 'RahasiaHutang99',
            'total_amount' => 500000,
            'installment_period' => 'monthly',
            'total_installments' => 5,
        ]);
        Transaction::create([
            'user_id' => $admin->id,
            'wallet_id' => $wallet->id,
            'type' => 'expense',
            'amount' => 100000,
            'note' => 'RahasiaHutang99',
            'input_source' => 'debt_sync',
            'transacted_at' => now('Asia/Jakarta'),
        ]);

        // While vault is locked, counterparty name must NOT appear on / or /transactions
        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('Mutasi Brankas')
            ->assertDontSee('RahasiaHutang99');

        $this->actingAs($admin)->get('/transactions')
            ->assertOk()
            ->assertSee('Mutasi Brankas')
            ->assertDontSee('RahasiaHutang99');

        $this->actingAs($admin)->get('/analytics')->assertOk();
        $this->actingAs($admin)->get('/analytics?tab=budgets')->assertOk();
        $this->actingAs($admin)->get('/analytics?tab=goals')->assertOk();
        $this->actingAs($admin)->get('/debts/lock')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('Privasi pengguna aktif');
        $this->actingAs($admin)->get('/account/change-password')->assertOk();

        // Unlock vault and render /debts
        $this->actingAs($admin)->post('/debts/unlock', [
            'vault_password' => '1234',
            'vault_password_confirmation' => '1234',
        ])->assertRedirect('/debts');

        $this->actingAs($admin)->get('/debts')->assertOk()->assertSee('RahasiaHutang99');
    }

    public function test_indonesian_rupiah_formatting_style(): void
    {
        $this->assertEquals('Rp.10.000', rupiah(10000));
        $this->assertEquals('Rp.100.000', rupiah(100000));
        $this->assertEquals('Rp.1.000.000', rupiah(1000000));
        $this->assertEquals('+Rp.25.000', rupiah(25000, true));
        $this->assertEquals('-Rp.50.000', rupiah(-50000, true));
    }

    public function test_wallet_crud_and_ownership_guards(): void
    {
        $admin = User::where('username', 'admin-')->firstOrFail();

        // Create new wallet
        $this->actingAs($admin)->post('/wallets', [
            'name' => 'SeaBank',
            'type' => 'bank',
            'initial_balance' => 250000,
            'is_default' => 1,
        ])->assertRedirect();

        $seabank = $admin->wallets()->where('name', 'SeaBank')->firstOrFail();
        $this->assertEquals(250000, $seabank->current_balance);
        $this->assertTrue($seabank->is_default);

        // Update wallet
        $this->actingAs($admin)->patch("/wallets/{$seabank->id}", [
            'name' => 'SeaBank Tabungan',
            'type' => 'bank',
            'initial_balance' => 300000,
            'is_default' => 1,
        ])->assertRedirect();

        $seabank->refresh();
        $this->assertEquals('SeaBank Tabungan', $seabank->name);
        $this->assertEquals(300000, $seabank->current_balance);

        // Cannot delete wallet that has transactions
        $tunai = $admin->wallets()->where('name', 'Tunai')->firstOrFail();
        Transaction::create([
            'user_id' => $admin->id,
            'wallet_id' => $tunai->id,
            'type' => 'expense',
            'amount' => 5000,
            'note' => 'Tes',
            'input_source' => 'manual',
            'transacted_at' => now('Asia/Jakarta'),
        ]);
        $this->actingAs($admin)->delete("/wallets/{$tunai->id}")->assertSessionHasErrors('wallet');

        // Can delete unused wallet
        $this->actingAs($admin)->delete("/wallets/{$seabank->id}")->assertRedirect();
        $this->assertDatabaseMissing('wallets', ['id' => $seabank->id]);

        // Strict ownership: admin gets 403 on another user's wallet
        $other = User::create([
            'name' => 'Other',
            'username' => 'otheruser',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'status' => 'active',
        ]);
        (new ProvisionNewUserAccount())->handle($other);
        $otherWallet = $other->wallets()->firstOrFail();

        $this->actingAs($admin)->patch("/wallets/{$otherWallet->id}", [
            'name' => 'Hack',
            'type' => 'cash',
            'initial_balance' => 0,
        ])->assertForbidden();
        $this->actingAs($admin)->delete("/wallets/{$otherWallet->id}")->assertForbidden();
    }
}
