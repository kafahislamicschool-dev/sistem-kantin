<?php

use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use App\Models\WalletLog;
use App\Support\ManualTopup;
use Illuminate\Support\Facades\Schema;

/**
 * TOPUP MANUAL (transfer bank + bukti WhatsApp + persetujuan admin).
 *
 * Kontrak:
 *  - Ortu submit → record pending (saldo TIDAK berubah) → halaman konfirmasi
 *    berisi Order ID, nama, NIS, nominal, rekening sekolah, tombol WhatsApp.
 *  - Admin Setujui → status success + saldo bertambah + WalletLog, dalam
 *    transaction + lockForUpdate, idempotent (tidak bisa approve 2x).
 *  - Admin Tolak → status failed, saldo TIDAK berubah.
 *  - Hanya admin (middleware IsAdmin) + CSRF.
 */

beforeEach(function () {
    if (! Schema::hasTable('topups')) {
        $this->markTestSkipped('Tabel topups tidak tersedia.');
    }

    config()->set('kantin.admin_whatsapp', '6287801177413');
    config()->set('kantin.bank', [
        'name' => 'Bank Syariah Indonesia (BSI)',
        'account_number' => '7123456789',
        'account_name' => 'Kantin Kaffah Islamic School',
    ]);
});

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function adminManual(): User
{
    $u = User::factory()->create();
    $u->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();

    return $u;
}

function kasirManual(): User
{
    $u = User::factory()->create();
    $u->forceFill(['role' => 'cashier', 'email_verified_at' => now()])->save();

    return $u;
}

function ortuManual(): User
{
    $u = User::factory()->create();
    $u->forceFill(['role' => 'parent', 'email_verified_at' => now()])->save();

    return $u;
}

function siswaManual(?User $ortu = null, float $saldo = 0): Student
{
    $s = Student::create([
        'class_id' => kelasF3()->id,
        'name' => 'Aisyah Putri',
        'nis' => 'NIS-' . uniqid(),
        'date_of_birth' => '2015-05-10',
        'user_id' => $ortu?->id,
    ]);
    $s->forceFill(['wallet_balance' => $saldo])->save();

    return $s;
}

function topupManual(Student $siswa, User $ortu, array $attrs = []): Topup
{
    return Topup::create(array_merge([
        'student_id' => $siswa->id,
        'parent_id' => $ortu->id,
        'order_id' => 'PT-TEST-' . uniqid(),
        'amount' => 50000,
        'payment_method' => 'pending_manual',
        'status' => 'pending',
    ], $attrs));
}

// ---------------------------------------------------------------------------
// Portal ortu: ajukan + halaman konfirmasi
// ---------------------------------------------------------------------------

test('submit topup manual mengarah ke halaman konfirmasi berisi rekening dan tombol WhatsApp', function () {
    $ortu = ortuManual();
    $siswa = siswaManual($ortu, 10000);

    $response = $this->actingAs($ortu)
        ->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

    $topup = Topup::where('student_id', $siswa->id)->firstOrFail();

    $response->assertRedirect(route('parent.topup.confirm', $topup));

    // Saldo BELUM bertambah.
    expect((float) $siswa->fresh()->wallet_balance)->toBe(10000.0);

    $this->actingAs($ortu)
        ->get(route('parent.topup.confirm', $topup))
        ->assertOk()
        ->assertSee($topup->order_id)
        ->assertSee('Aisyah Putri')
        ->assertSee($siswa->nis)
        ->assertSee('50.000')
        // Rekening sekolah dari config.
        ->assertSee('Bank Syariah Indonesia (BSI)')
        ->assertSee('7123456789')
        ->assertSee('Kantin Kaffah Islamic School')
        // Tombol WhatsApp mencolok + link wa.me.
        ->assertSee('Kirim Bukti Transfer via WhatsApp')
        ->assertSee('https://wa.me/6287801177413?text=', false)
        // Pesan otomatis mengandung Order ID ter-encode.
        ->assertSee(rawurlencode($topup->order_id));
});

test('pesan WhatsApp berformat benar dan ter-encode penuh', function () {
    $ortu = ortuManual();
    $siswa = siswaManual($ortu);
    $topup = topupManual($siswa, $ortu, ['order_id' => 'PT-ORDER-ABC', 'amount' => 75000]);

    $pesan = $topup->whatsappMessage();

    expect($pesan)
        ->toContain('Halo Admin Kantin, saya orang tua dari Aisyah Putri (NIS: ' . $siswa->nis . ').')
        ->toContain('Top-up Saldo Manual sebesar Rp 75.000 (Order ID: PT-ORDER-ABC).')
        ->toContain('Berikut saya lampirkan bukti transfernya. Mohon bantuannya untuk disetujui. Terima kasih!');

    $url = $topup->whatsappUrl();

    expect($url)->toStartWith('https://wa.me/6287801177413?text=')
        ->and($url)->toContain(rawurlencode($pesan))
        // Newline harus ter-encode, tidak ada newline mentah di URL.
        ->and(substr($url, strlen('https://wa.me/')))->not->toContain("\n");
});

test('nomor admin WhatsApp dinormalisasi dari format lokal 08', function () {
    config()->set('kantin.admin_whatsapp', '0878-0117-7413');

    expect(ManualTopup::adminWhatsapp())->toBe('6287801177413');
});

test('ortu lain tidak bisa membuka halaman konfirmasi topup milik orang lain', function () {
    $ortu = ortuManual();
    $siswa = siswaManual($ortu);
    $topup = topupManual($siswa, $ortu);

    $this->actingAs(ortuManual())
        ->get(route('parent.topup.confirm', $topup))
        ->assertForbidden();

    // Admin pun bukan pemilik pengajuan → ditolak (dialihkan dari area ortu).
    $this->actingAs(adminManual())
        ->get(route('parent.topup.confirm', $topup))
        ->assertRedirect(route('dashboard'));
});

test('riwayat topup menampilkan tombol WhatsApp hanya untuk status pending', function () {
    $ortu = ortuManual();
    $siswa = siswaManual($ortu);

    $pending = topupManual($siswa, $ortu, ['order_id' => 'PT-RIWAYAT-PENDING']);
    $sukses = topupManual($siswa, $ortu, ['order_id' => 'PT-RIWAYAT-SUKSES', 'status' => 'success']);
    $gagal = topupManual($siswa, $ortu, ['order_id' => 'PT-RIWAYAT-GAGAL', 'status' => 'failed']);

    $this->actingAs($ortu)
        ->get(route('parent.topup.history'))
        ->assertOk()
        ->assertSee('Konfirmasi via WhatsApp')
        ->assertSee('Menunggu')
        ->assertSee('Berhasil')
        ->assertSee('Ditolak')
        ->assertSee($pending->order_id)
        ->assertSee($sukses->order_id)
        ->assertSee($gagal->order_id);
});

// ---------------------------------------------------------------------------
// Admin: setujui
// ---------------------------------------------------------------------------

test('admin menyetujui topup manual menambah saldo dan mencatat wallet log', function () {
    $ortu = ortuManual();
    $admin = adminManual();
    $siswa = siswaManual($ortu, 10000);
    $topup = topupManual($siswa, $ortu, ['amount' => 50000]);

    $this->actingAs($admin)
        ->post(route('topups.approve', $topup))
        ->assertRedirect(route('topups.index'))
        ->assertSessionHas('success');

    $topup->refresh();
    expect($topup->status)->toBe('success')
        ->and($topup->reviewed_by)->toBe($admin->id)
        ->and($topup->reviewed_at)->not->toBeNull();

    expect((float) $siswa->fresh()->wallet_balance)->toBe(60000.0);

    $log = WalletLog::where('student_id', $siswa->id)->where('type', 'topup')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and((float) $log->amount)->toBe(50000.0)
        ->and((float) $log->last_balance)->toBe(10000.0)
        ->and((float) $log->new_balance)->toBe(60000.0)
        ->and($log->description)->toBe('Topup Manual disetujui Admin (Order: '.$topup->order_id.')');
});

test('menyetujui dua kali tidak menambah saldo dua kali (idempotent)', function () {
    $ortu = ortuManual();
    $admin = adminManual();
    $siswa = siswaManual($ortu, 0);
    $topup = topupManual($siswa, $ortu, ['amount' => 25000]);

    $this->actingAs($admin)->post(route('topups.approve', $topup))->assertSessionHas('success');
    $this->actingAs($admin)->post(route('topups.approve', $topup))->assertSessionHas('error');

    expect((float) $siswa->fresh()->wallet_balance)->toBe(25000.0)
        ->and(WalletLog::where('student_id', $siswa->id)->count())->toBe(1);
});

test('topup yang sudah ditolak tidak bisa disetujui', function () {
    $ortu = ortuManual();
    $admin = adminManual();
    $siswa = siswaManual($ortu, 0);
    $topup = topupManual($siswa, $ortu, ['status' => 'failed']);

    $this->actingAs($admin)->post(route('topups.approve', $topup))->assertSessionHas('error');

    expect((float) $siswa->fresh()->wallet_balance)->toBe(0.0)
        ->and($topup->fresh()->status)->toBe('failed');
});

// ---------------------------------------------------------------------------
// Admin: tolak
// ---------------------------------------------------------------------------

test('admin menolak topup manual tanpa mengubah saldo', function () {
    $ortu = ortuManual();
    $admin = adminManual();
    $siswa = siswaManual($ortu, 10000);
    $topup = topupManual($siswa, $ortu);

    $this->actingAs($admin)
        ->post(route('topups.reject', $topup))
        ->assertRedirect(route('topups.index'))
        ->assertSessionHas('success');

    expect($topup->fresh()->status)->toBe('failed')
        ->and($topup->fresh()->reviewed_by)->toBe($admin->id)
        ->and((float) $siswa->fresh()->wallet_balance)->toBe(10000.0)
        ->and(WalletLog::where('student_id', $siswa->id)->count())->toBe(0);
});

test('menolak topup yang sudah success tidak berubah apa pun', function () {
    $ortu = ortuManual();
    $admin = adminManual();
    $siswa = siswaManual($ortu, 5000);
    $topup = topupManual($siswa, $ortu, ['status' => 'success']);

    $this->actingAs($admin)->post(route('topups.reject', $topup))->assertSessionHas('error');

    expect($topup->fresh()->status)->toBe('success')
        ->and((float) $siswa->fresh()->wallet_balance)->toBe(5000.0);
});

// ---------------------------------------------------------------------------
// Otorisasi
// ---------------------------------------------------------------------------

test('kasir dan ortu tidak bisa menyetujui atau menolak topup', function () {
    $ortu = ortuManual();
    $siswa = siswaManual($ortu, 0);
    $topup = topupManual($siswa, $ortu);

    $this->actingAs(kasirManual())
        ->post(route('topups.approve', $topup))
        ->assertRedirect(route('pos.index'));

    $this->actingAs($ortu)
        ->post(route('topups.reject', $topup))
        ->assertRedirect(route('pos.index'));

    expect($topup->fresh()->status)->toBe('pending')
        ->and((float) $siswa->fresh()->wallet_balance)->toBe(0.0);
});

test('guest tidak bisa menyetujui topup', function () {
    $ortu = ortuManual();
    $siswa = siswaManual($ortu);
    $topup = topupManual($siswa, $ortu);

    $this->post(route('topups.approve', $topup))->assertRedirect(route('login'));

    expect($topup->fresh()->status)->toBe('pending');
});

test('route approve dan reject hanya menerima POST (CSRF-protected form)', function () {
    $ortu = ortuManual();
    $siswa = siswaManual($ortu);
    $topup = topupManual($siswa, $ortu);

    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($r) => in_array($r->getName(), ['topups.approve', 'topups.reject'], true));

    expect($routes)->toHaveCount(2);
    $routes->each(function ($r) {
        expect($r->methods())->toContain('POST')
            ->and($r->methods())->not->toContain('GET');
    });
});

test('halaman admin topups menampilkan tombol Setujui dan Tolak untuk pending', function () {
    $ortu = ortuManual();
    $admin = adminManual();
    $siswa = siswaManual($ortu);
    $topup = topupManual($siswa, $ortu);

    $this->actingAs($admin)
        ->get(route('topups.index'))
        ->assertOk()
        ->assertSee('Setujui')
        ->assertSee('Tolak')
        ->assertSee(route('topups.approve', $topup), false)
        ->assertSee(route('topups.reject', $topup), false);
});
