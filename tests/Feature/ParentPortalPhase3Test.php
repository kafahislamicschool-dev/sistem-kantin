<?php

use App\Models\Product;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Topup;
use App\Models\User;
use App\Models\WalletLog;
use Illuminate\Support\Facades\Schema;

/**
 * PORTAL ORANG TUA — FASE 3 (Dashboard mobile) tests.
 *
 * Menguji:
 *  - Akses dashboard hanya untuk role parent (guest & admin ditolak).
 *  - OWNERSHIP: ortu tidak bisa lihat data anak orang lain (403).
 *  - Saldo read-only (tidak ada endpoint yang mengubah saldo dari portal).
 *  - Struk/rincian transaksi: hanya transaksi milik anak ortu.
 *  - Topup: pending flow (saldo TIDAK berubah) + fail-closed Flip.
 *  - Profile: ganti email butuh password, ganti password butuh password lama.
 *  - Multi-anak: klaim anak lain dari dashboard.
 */

beforeEach(function () {
    if (! Schema::hasTable('students')) {
        $this->markTestSkipped('Tabel students tidak tersedia.');
    }

    // Pastikan reCAPTCHA nonaktif di test (env produksi tidak boleh bocor ke sini).
    config()->set('kantin.recaptcha.secret_key', null);
    config()->set('kantin.recaptcha.site_key', null);
});

// ---------------------------------------------------------------------------
// Helper
// ---------------------------------------------------------------------------

function kelasF3(): SchoolClass
{
    return SchoolClass::create([
        'name' => 'Kelas ' . uniqid(),
        'daily_limit_regular' => 100000,
        'daily_limit_free_day' => 100000,
    ]);
}

function ortuF3(): User
{
    $u = User::factory()->create();
    $u->forceFill(['role' => 'parent', 'email_verified_at' => now()])->save();

    return $u;
}

function siswaF3(?User $ortu = null, array $attrs = []): Student
{
    $s = Student::create(array_merge([
        'class_id' => kelasF3()->id,
        'name' => 'Anak ' . uniqid(),
        'nis' => 'NIS-' . uniqid(),
        'date_of_birth' => '2015-05-10',
        'user_id' => $ortu?->id,
    ], $attrs));

    return $s;
}

// ---------------------------------------------------------------------------
// Akses & middleware
// ---------------------------------------------------------------------------

test('guest tidak bisa akses dashboard ortu', function () {
    $this->get(route('parent.dashboard'))->assertRedirectContains('/parent/login');
});

test('admin tidak bisa akses dashboard ortu', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $this->actingAs($admin)
        ->get(route('parent.dashboard'))
        ->assertRedirect(route('dashboard'));
});

test('parent bisa akses dashboard', function () {
    $ortu = ortuF3();
    siswaF3($ortu);

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->get(route('parent.dashboard'))
        ->assertOk()
        ->assertSee('Sisa Saldo');
});

test('sesi portal kedaluwarsa memaksa masuk ulang', function () {
    $ortu = ortuF3();
    siswaF3($ortu);

    // Verifikasi 13 jam lalu, batas default 12 jam.
    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->subHours(13)->timestamp])
        ->get(route('parent.dashboard'))
        ->assertRedirectContains('/parent/login')
        ->assertSessionHas('parent_portal_expired');

    expect(auth()->check())->toBeFalse();
});

// ---------------------------------------------------------------------------
// OWNERSHIP CHECK
// ---------------------------------------------------------------------------

test('ortu tidak bisa lihat saldo anak orang lain', function () {
    $ortu = ortuF3();
    $lain = ortuF3();
    $anakLain = siswaF3($lain);

    $this->actingAs($ortu)
        ->get(route('parent.balance', $anakLain))
        ->assertForbidden();
});

test('ortu tidak bisa lihat transaksi anak orang lain', function () {
    $ortu = ortuF3();
    $anakLain = siswaF3(ortuF3());

    $this->actingAs($ortu)
        ->get(route('parent.transactions', $anakLain))
        ->assertForbidden();
});

test('ortu tidak bisa akses detail transaksi anak orang lain', function () {
    $ortu = ortuF3();
    $anakLain = siswaF3(ortuF3());

    $kasir = User::factory()->create();
    $trx = Transaction::create([
        'invoice_code' => 'INV-' . uniqid(),
        'student_id' => $anakLain->id,
        'cashier_id' => $kasir->id,
        'total_amount' => 5000,
        'status' => 'success',
    ]);

    $this->actingAs($ortu)
        ->get(route('parent.transaction.detail', [$anakLain, $trx->id]))
        ->assertForbidden();
});

test('ortu tidak bisa ajukan topup untuk anak orang lain', function () {
    $ortu = ortuF3();
    $anakLain = siswaF3(ortuF3());

    $this->actingAs($ortu)
        ->post(route('parent.topup.submit', $anakLain), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ])
        ->assertForbidden();

    expect(Topup::where('student_id', $anakLain->id)->count())->toBe(0);
});

// ---------------------------------------------------------------------------
// Saldo read-only
// ---------------------------------------------------------------------------

test('dashboard menampilkan saldo anak (read-only, tidak berubah)', function () {
    $ortu = ortuF3();
    $anak = siswaF3($ortu);
    $anak->forceFill(['wallet_balance' => 75000])->save();

    $this->actingAs($ortu)
        ->get(route('parent.dashboard'))
        ->assertOk()
        ->assertSee('75.000');

    // Tidak ada perubahan saldo dari akses read-only.
    expect((float) $anak->fresh()->wallet_balance)->toBe(75000.0);
});

test('halaman mutasi saldo hanya menampilkan log milik anak sendiri', function () {
    $ortu = ortuF3();
    $anak = siswaF3($ortu);
    $anak->forceFill(['wallet_balance' => 20000])->save();

    WalletLog::create([
        'student_id' => $anak->id,
        'type' => 'topup',
        'amount' => 20000,
        'last_balance' => 0,
        'new_balance' => 20000,
        'description' => 'Topup awal',
    ]);

    $this->actingAs($ortu)
        ->get(route('parent.balance', $anak))
        ->assertOk()
        ->assertSee('Topup awal');
});

// ---------------------------------------------------------------------------
// Struk / transaksi
// ---------------------------------------------------------------------------

test('ortu melihat rincian item transaksi anaknya', function () {
    $ortu = ortuF3();
    $anak = siswaF3($ortu);
    $kasir = User::factory()->create();
    $supplier = Supplier::create(['name' => 'Supplier A']);
    $produk = Product::create([
        'sku' => 'SKU-' . uniqid(),
        'name' => 'Nasi Goreng',
        'price_capital' => 7000,
        'price_sell' => 10000,
        'stock' => 50,
        'supplier_id' => $supplier->id,
    ]);

    $trx = Transaction::create([
        'invoice_code' => 'INV-STRUK-1',
        'student_id' => $anak->id,
        'cashier_id' => $kasir->id,
        'total_amount' => 20000,
        'status' => 'success',
    ]);

    TransactionItem::create([
        'transaction_id' => $trx->id,
        'product_id' => $produk->id,
        'qty' => 2,
        'price_at_transaction' => 10000,
        'capital_at_transaction' => 7000,
        'subtotal' => 20000,
    ]);

    $this->actingAs($ortu)
        ->get(route('parent.transaction.detail', [$anak, $trx->id]))
        ->assertOk()
        ->assertSee('Nasi Goreng')
        ->assertSee('INV-STRUK-1');
});

// ---------------------------------------------------------------------------
// Topup: pending flow + fail-closed
// ---------------------------------------------------------------------------

test('ajukan topup manual membuat record pending tanpa mengubah saldo', function () {
    $ortu = ortuF3();
    $anak = siswaF3($ortu);
    $anak->forceFill(['wallet_balance' => 10000])->save();

    $this->actingAs($ortu)
        ->post(route('parent.topup.submit', $anak), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ])
        // Fase TOPUP MANUAL: ortu diarahkan ke halaman konfirmasi (rekening + WA).
        ->assertRedirect(route('parent.topup.confirm', Topup::where('student_id', $anak->id)->firstOrFail()));

    $topup = Topup::where('student_id', $anak->id)->first();
    expect($topup)->not->toBeNull()
        ->and($topup->status)->toBe('pending')
        ->and((float) $topup->amount)->toBe(50000.0)
        ->and($topup->parent_id)->toBe($ortu->id);

    // SALDO TIDAK BERTAMBAH (read-only sampai admin approve).
    expect((float) $anak->fresh()->wallet_balance)->toBe(10000.0);
});

test('topup flip fail-closed saat kredensial kosong', function () {
    config()->set('kantin.flip.secret_key', null);
    config()->set('kantin.flip.validation_token', null);

    $ortu = ortuF3();
    $anak = siswaF3($ortu);

    $this->actingAs($ortu)
        ->post(route('parent.topup.submit', $anak), [
            'amount' => 50000,
            'method' => 'flip',
        ])
        ->assertSessionHas('error');

    // Tidak ada record topup dibuat (fail-closed, tidak crash).
    expect(Topup::where('student_id', $anak->id)->count())->toBe(0);
});

test('topup menolak nominal di luar batas', function () {
    $ortu = ortuF3();
    $anak = siswaF3($ortu);

    $this->actingAs($ortu)
        ->post(route('parent.topup.submit', $anak), [
            'amount' => 100, // di bawah minimum
            'method' => 'pending_manual',
        ])
        ->assertSessionHasErrors('amount');
});

test('daftar riwayat topup hanya menampilkan milik ortu sendiri', function () {
    $ortu = ortuF3();
    $anak = siswaF3($ortu);

    $topupSaya = Topup::create([
        'student_id' => $anak->id,
        'parent_id' => $ortu->id,
        'order_id' => 'ORD-SAYA-1',
        'amount' => 25000,
        'payment_method' => 'pending_manual',
        'status' => 'pending',
    ]);

    $ortuLain = ortuF3();
    $anakLain = siswaF3($ortuLain);
    Topup::create([
        'student_id' => $anakLain->id,
        'parent_id' => $ortuLain->id,
        'order_id' => 'ORD-LAIN-1',
        'amount' => 999000,
        'payment_method' => 'pending_manual',
        'status' => 'pending',
    ]);

    $this->actingAs($ortu)
        ->get(route('parent.topup.history'))
        ->assertOk()
        ->assertSee('ORD-SAYA-1')
        ->assertDontSee('ORD-LAIN-1');
});

// ---------------------------------------------------------------------------
// Profile
// ---------------------------------------------------------------------------

test('profil tidak lagi menampilkan email atau status verifikasi email', function () {
    $ortu = ortuF3();
    siswaF3($ortu);

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->get(route('parent.profile'))
        ->assertOk()
        ->assertDontSee('Email Terverifikasi')
        ->assertDontSee('Belum Verifikasi')
        ->assertDontSee('belum diverifikasi');
});

test('ortu bisa mengubah nama tampilan', function () {
    $ortu = ortuF3();

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->put(route('parent.profile.update'), ['name' => 'Ibu Siti'])
        ->assertSessionHasNoErrors();

    expect($ortu->fresh()->name)->toBe('Ibu Siti');
});

test('endpoint ganti password sudah tidak ada (fitur dihapus)', function () {
    // Fitur password portal orang tua sengaja dihapus: akun ortu login via
    // verifikasi 3 data siswa tanpa password. Route & UI-nya sudah bersih.
    $ortu = ortuF3();

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->put(route('parent.profile.update'), [
            'name' => 'Ibu Siti',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertSessionHasNoErrors();

    // Nama tetap terupdate...
    expect($ortu->fresh()->name)->toBe('Ibu Siti');
    // ...tapi password TIDAK boleh berubah lewat endpoint profil.
    expect(\Illuminate\Support\Facades\Hash::check('PasswordBaru123', $ortu->fresh()->password))->toBeFalse();
});

test('route ganti password sudah dihapus', function () {
    $ortu = ortuF3();

    expect(fn () => route('parent.profile.password'))->toThrow(\Symfony\Component\Routing\Exception\RouteNotFoundException::class);
});

test('endpoint ganti email sudah tidak ada', function () {
    $ortu = ortuF3();

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->patch('/parent/profile/email', ['email' => 'x@example.com'])
        ->assertNotFound();
});

// ---------------------------------------------------------------------------
// Multi-anak
// ---------------------------------------------------------------------------

test('ortu bisa klaim anak lain dari dashboard bila nomor HP sama', function () {
    $ortu = ortuF3();

    // Anak lama terdaftar di akun ortu ini dengan nomor HP ortu.
    // Nomor HP adalah identitas keluarga: klaim hanya boleh bila nomornya sama.
    siswaF3($ortu, ['nis' => 'NIS-ANAK-1', 'date_of_birth' => '2015-01-01', 'phone' => '081234567890']);

    $anakBaru = siswaF3(null, ['nis' => 'NIS-BARU-9', 'date_of_birth' => '2016-01-01', 'phone' => '081234567890']);

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->post(route('parent.claim-child.store'), [
            'nis' => 'NIS-BARU-9',
            'date_of_birth' => '2016-01-01',
            'phone_last4' => '7890',
        ])
        ->assertRedirect(route('parent.dashboard', ['child_id' => $anakBaru->id]));

    expect($anakBaru->fresh()->user_id)->toBe($ortu->id);
});

test('ortu TIDAK bisa klaim anak dengan nomor HP berbeda', function () {
    $ortu = ortuF3();

    // Anak terdaftar memakai nomor 081234567890.
    siswaF3($ortu, ['nis' => 'NIS-ANAK-1', 'date_of_birth' => '2015-01-01', 'phone' => '081234567890']);

    // Anak kedua nomornya BEDA → bukan satu keluarga menurut data.
    $anakLain = siswaF3(null, ['nis' => 'NIS-BEDA-HP', 'date_of_birth' => '2016-01-01', 'phone' => '089999998888']);

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->post(route('parent.claim-child.store'), [
            'nis' => 'NIS-BEDA-HP',
            'date_of_birth' => '2016-01-01',
            'phone_last4' => '8888',
        ])
        ->assertSessionHasErrors('nis');

    expect($anakLain->fresh()->user_id)->toBeNull();
});

test('format nomor 62 dan 0 dianggap sama saat klaim anak', function () {
    $ortu = ortuF3();

    // Anak lama tersimpan dengan awalan 0.
    siswaF3($ortu, ['nis' => 'NIS-ANAK-1', 'date_of_birth' => '2015-01-01', 'phone' => '081234567890']);

    // Anak baru tersimpan dengan awalan 62 (bentuk internasional) — orang yang sama.
    $anakBaru = siswaF3(null, ['nis' => 'NIS-62', 'date_of_birth' => '2016-01-01', 'phone' => '6281234567890']);

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->post(route('parent.claim-child.store'), [
            'nis' => 'NIS-62',
            'date_of_birth' => '2016-01-01',
            'phone_last4' => '7890',
        ])
        ->assertRedirect(route('parent.dashboard', ['child_id' => $anakBaru->id]));

    expect($anakBaru->fresh()->user_id)->toBe($ortu->id);
});

test('akun ortu tanpa nomor HP terdaftar tidak bisa klaim anak (fail-closed)', function () {
    $ortu = ortuF3();

    // Anak terdaftar TANPA nomor HP → tidak ada pembanding.
    siswaF3($ortu, ['nis' => 'NIS-TANPA-HP', 'date_of_birth' => '2015-01-01', 'phone' => null]);

    $anakBaru = siswaF3(null, ['nis' => 'NIS-ADA-HP', 'date_of_birth' => '2016-01-01', 'phone' => '081234567890']);

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->post(route('parent.claim-child.store'), [
            'nis' => 'NIS-ADA-HP',
            'date_of_birth' => '2016-01-01',
            'phone_last4' => '7890',
        ])
        ->assertSessionHasErrors('nis');

    expect($anakBaru->fresh()->user_id)->toBeNull();
});

test('ortu tidak bisa klaim anak yang sudah milik ortu lain', function () {
    $ortu = ortuF3();
    $anakOrangLain = siswaF3(ortuF3(), ['nis' => 'NIS-SUDAH-1', 'date_of_birth' => '2016-01-01', 'phone' => '081234567890']);

    $this->actingAs($ortu)
        ->withSession(['parent_portal_verified_at' => now()->timestamp])
        ->post(route('parent.claim-child.store'), [
            'nis' => 'NIS-SUDAH-1',
            'date_of_birth' => '2016-01-01',
            'phone_last4' => '7890',
        ])
        ->assertSessionHasErrors('nis');

    expect($anakOrangLain->fresh()->user_id)->not->toBe($ortu->id);
});
