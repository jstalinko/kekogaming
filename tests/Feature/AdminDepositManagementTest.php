<?php

namespace Tests\Feature;

use App\Models\Mutasi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminDepositManagementTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createRegularUser(string $email, int $balance = 0): User
    {
        $user = new User();
        $user->name = 'Deposit Tester';
        $user->email = $email;
        $user->phone = '081234567899';
        $user->password = bcrypt('password');
        $user->level = 'user';
        $user->balance = $balance;
        $user->apikey = 'deposit-test-key-' . uniqid();
        $user->save();

        return $user;
    }

    public function test_user_can_submit_qris_deposit_request_and_view_pending_status()
    {
        $user = $this->createRegularUser('deposit-submit@example.com', 50000);

        $response = $this->actingAs($user)->post('/saldo/deposit', [
            'nominal' => 200000,
            'angka_unik' => 145,
            'total' => 200145,
            'nama_pengirim' => 'Budi Santoso',
        ]);

        $response->assertRedirect('/saldo/deposit');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mutasis', [
            'user_id' => $user->id,
            'type' => Mutasi::TYPE_IN,
            'amount' => 200000,
            'unique_code' => 145,
            'total_transfer' => 200145,
            'sender_name' => 'Budi Santoso',
            'status' => Mutasi::STATUS_PENDING,
        ]);

        // Balance must NOT increase before admin approves
        $user->refresh();
        $this->assertSame(50000, (int) $user->balance);

        // User sees their pending deposit on /saldo/deposit and /saldo/mutasi
        $depositPage = $this->actingAs($user)->get('/saldo/deposit');
        $depositPage->assertStatus(200);
        $depositPage->assertSee('Budi Santoso');
        $depositPage->assertSee('Rp. 200.145');
        $depositPage->assertSee('PENDING');

        $mutasiPage = $this->actingAs($user)->get('/saldo/mutasi');
        $mutasiPage->assertStatus(200);
        $mutasiPage->assertSee('Budi Santoso');
        $mutasiPage->assertSee('PENDING');
    }

    public function test_user_deposit_validates_required_fields()
    {
        $user = $this->createRegularUser('deposit-validate@example.com');

        $res = $this->actingAs($user)->from('/saldo/deposit')->post('/saldo/deposit', [
            'nominal' => '',
            'nama_pengirim' => '',
        ]);

        $res->assertRedirect('/saldo/deposit');
        $res->assertSessionHasErrors(['nominal', 'nama_pengirim']);
    }

    public function test_non_admin_cannot_access_or_process_admin_deposits()
    {
        $user = $this->createRegularUser('deposit-nonadmin@example.com');

        $deposit = Mutasi::create([
            'user_id' => $user->id,
            'type' => Mutasi::TYPE_IN,
            'amount' => 100000,
            'unique_code' => 123,
            'total_transfer' => 100123,
            'sender_name' => 'Non Admin Sender',
            'description' => 'Deposit saldo Rp. 100.000',
            'status' => Mutasi::STATUS_PENDING,
        ]);

        $this->actingAs($user)->get('/adminpanel/deposits')->assertRedirect('/?wtf');
        $this->actingAs($user)->post('/adminpanel/deposits/' . $deposit->id . '/approve')->assertRedirect('/?wtf');
        $this->actingAs($user)->post('/adminpanel/deposits/' . $deposit->id . '/reject')->assertRedirect('/?wtf');

        $deposit->refresh();
        $this->assertSame(Mutasi::STATUS_PENDING, $deposit->status);
    }

    public function test_admin_can_monitor_filter_and_approve_deposit_without_double_credit()
    {
        $admin = $this->adminUser();
        $user = $this->createRegularUser('deposit-approve@example.com', 25000);

        $pending = Mutasi::create([
            'user_id' => $user->id,
            'type' => Mutasi::TYPE_IN,
            'amount' => 300000,
            'unique_code' => 278,
            'total_transfer' => 300278,
            'sender_name' => 'Siti Aminah',
            'description' => 'Deposit saldo Rp. 300.000 (QRIS - A/N Siti Aminah)',
            'status' => Mutasi::STATUS_PENDING,
        ]);

        // Outgoing wallet purchase must NOT appear on deposit page
        $walletPurchase = Mutasi::create([
            'user_id' => $user->id,
            'type' => Mutasi::TYPE_OUT,
            'amount' => 15000,
            'description' => 'Pembelian 86 Diamonds',
            'status' => Mutasi::STATUS_SUCCESS,
        ]);

        // Admin views /adminpanel/deposits
        $indexRes = $this->actingAs($admin)->get('/adminpanel/deposits');
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Permintaan Deposit Saldo (QRIS Manual)');
        $indexRes->assertSee('Siti Aminah');
        $indexRes->assertSee('Rp. 300.000');
        $indexRes->assertSee('Rp. 300.278');
        $indexRes->assertSee('Kode Unik +278');
        $indexRes->assertSee(route('adminpanel.deposits.approve', $pending->id), false);
        $indexRes->assertSee(route('adminpanel.deposits.reject', $pending->id), false);
        $indexRes->assertDontSee('Pembelian 86 Diamonds');

        // Cannot approve an outgoing mutasi
        $this->actingAs($admin)->post('/adminpanel/deposits/' . $walletPurchase->id . '/approve')
            ->assertStatus(404);

        // Approve pending deposit
        $approveRes = $this->actingAs($admin)->post('/adminpanel/deposits/' . $pending->id . '/approve', [
            'admin_note' => 'QRIS masuk BCA',
        ]);
        $approveRes->assertRedirect('/adminpanel/deposits');
        $approveRes->assertSessionHas('success');

        $pending->refresh();
        $user->refresh();

        $this->assertSame(Mutasi::STATUS_SUCCESS, $pending->status);
        $this->assertSame('QRIS masuk BCA', $pending->admin_note);
        $this->assertSame((int) $admin->id, (int) $pending->processed_by);
        $this->assertNotNull($pending->processed_at);
        $this->assertSame(325000, (int) $user->balance);

        // Second approve attempt must fail safely and NOT double-credit balance
        $secondApprove = $this->actingAs($admin)->post('/adminpanel/deposits/' . $pending->id . '/approve');
        $secondApprove->assertRedirect('/adminpanel/deposits');
        $secondApprove->assertSessionHas('error', 'Request deposit sudah diproses sebelumnya.');

        // Legacy API confirm also cannot double-credit
        $apiConfirm = $this->get('/api/deposit-confirm?id=' . $pending->id . '&signature=' . md5($pending->id . 'xdroid'));
        $apiConfirm->assertStatus(200);
        $apiConfirm->assertJson(['status' => 'error']);

        $user->refresh();
        $this->assertSame(325000, (int) $user->balance);

        // Status filters work properly
        $this->actingAs($admin)->get('/adminpanel/deposits?status=success')
            ->assertStatus(200)
            ->assertSee('Siti Aminah')
            ->assertSee('APPROVED')
            ->assertSee('QRIS masuk BCA');

        $this->actingAs($admin)->get('/adminpanel/deposits?status=pending')
            ->assertStatus(200)
            ->assertDontSee('Siti Aminah');
    }

    public function test_admin_can_reject_deposit_without_adding_balance()
    {
        $admin = $this->adminUser();
        $user = $this->createRegularUser('deposit-reject@example.com', 10000);

        $pending = Mutasi::create([
            'user_id' => $user->id,
            'type' => Mutasi::TYPE_IN,
            'amount' => 500000,
            'unique_code' => 99,
            'total_transfer' => 500099,
            'sender_name' => 'Pengirim Tidak Dikenal',
            'description' => 'Deposit saldo Rp. 500.000 (QRIS - A/N Pengirim Tidak Dikenal)',
            'status' => Mutasi::STATUS_PENDING,
        ]);

        $rejectRes = $this->actingAs($admin)->post('/adminpanel/deposits/' . $pending->id . '/reject', [
            'admin_note' => 'Mutasi QRIS tidak ditemukan',
        ]);
        $rejectRes->assertRedirect('/adminpanel/deposits');
        $rejectRes->assertSessionHas('success');

        $pending->refresh();
        $user->refresh();

        $this->assertSame(Mutasi::STATUS_FAILED, $pending->status);
        $this->assertSame('Mutasi QRIS tidak ditemukan', $pending->admin_note);
        $this->assertSame((int) $admin->id, (int) $pending->processed_by);
        $this->assertNotNull($pending->processed_at);
        $this->assertSame(10000, (int) $user->balance);

        // Attempting to approve an already rejected deposit must fail and keep balance unchanged
        $approveAfterReject = $this->actingAs($admin)->post('/adminpanel/deposits/' . $pending->id . '/approve');
        $approveAfterReject->assertRedirect('/adminpanel/deposits');
        $approveAfterReject->assertSessionHas('error', 'Request deposit sudah diproses sebelumnya.');

        $user->refresh();
        $this->assertSame(10000, (int) $user->balance);

        // User sees REJECTED status and admin note on /saldo/mutasi
        $this->actingAs($user)->get('/saldo/mutasi')
            ->assertStatus(200)
            ->assertSee('REJECTED')
            ->assertSee('Mutasi QRIS tidak ditemukan');
    }
}
