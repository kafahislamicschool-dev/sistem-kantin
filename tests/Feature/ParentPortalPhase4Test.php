<?php

use App\Models\ParentClaimLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

/**
 * PORTAL ORANG TUA — FASE 4 (Akses Ringkas Tanpa Registrasi) tests.
 *
 * Menguji kontrak baru:
 *  - Satu pintu masuk /parent/login (+ alias /parent/claim) dengan 3 field:
 *    NIS + tanggal lahir + 4 digit terakhir No. HP. Tidak ada email/password.
 *  - Verifikasi cocok → sesi authenticated dibuat otomatis → dashboard 200.
 *  - Salah satu data salah → pesan SERAGAM, tidak membocorkan data mana.
 *  - Rate limiter ketat: 5x salah → lockout 15 menit (per-IP dan per-NIS).
 *  - reCAPTCHA fail-closed bila secret key dikonfigurasi.
 *  - Audit tiap percobaan ke parent_claim_logs (tanpa menyimpan DOB/HP).
 *  - Akun portal: role parent, tanpa email asli, email_verified_at terisi
 *    (tidak ada banner "email belum diverifikasi").
 *  - Multi-anak: nomor HP sama → akun ortu dipakai ulang.
 *  - Tidak ada route registrasi/verifikasi/lupa password lagi.
 */

beforeEach(function () {
    if (! Schema::hasTable('students')) {
        $this->markTestSkipped('Tabel students tidak tersedia.');
    }

    // Isolasi rate limiter antar test.
    collect(['parent-claim-ip|127.0.0.1', 'parent-claim-nis|1001'])
        ->each(fn ($k) => RateLimiter::clear($k));

    config()->set('kantin.recaptcha.secret_key', null);
    config()->set('kantin.recaptcha.site_key', null);
    config()->set('kantin.parent_portal.claim_max_attempts', 10);
    config()->set('kantin.parent_portal.claim_lockout_seconds', 900);
    config()->set('kantin.parent_portal.session_minutes', 720);
});

// ---------------------------------------------------------------------------
// Helper
// ---------------------------------------------------------------------------

function kelasF4(): SchoolClass
{
    return SchoolClass::create([
        'name' => 'Kelas ' . uniqid(),
        'daily_limit_regular' => 100000,
        'daily_limit_free_day' => 100000,
    ]);
}

function siswaF4(array $attrs = []): Student
{
    $status = $attrs['status'] ?? 'active';
    unset($attrs['status']);

    $student = Student::create(array_merge([
        'class_id' => kelasF4()->id,
        'name' => 'Budi Santoso',
        'nis' => 'NIS-' . uniqid(),
        'date_of_birth' => '2015-05-10',
        'phone' => '081234567890',
    ], $attrs));

    if ($status !== 'active') {
        $student->forceFill(['status' => $status])->save();
    }

    return $student;
}

function masukF4(string $nis, string $dob = '2015-05-10', string $last4 = '7890')
{
    return test()->post(route('parent.login.store'), [
        'nis' => $nis,
        'date_of_birth' => $dob,
        'phone_last4' => $last4,
    ]);
}

// ---------------------------------------------------------------------------
// Halaman masuk
// ---------------------------------------------------------------------------

test('halaman masuk portal bisa diakses tanpa login', function () {
    $this->get(route('parent.login'))
        ->assertOk()
        ->assertSee('NIS Anak')
        ->assertSee('Tanggal Lahir Anak')
        ->assertSee('4 Digit Terakhir')
        // Tidak ada lagi email/password di pintu masuk.
        ->assertDontSee('name="email"', false)
        ->assertDontSee('name="password"', false);
});

test('alias lama /parent/claim tetap berfungsi', function () {
    $this->get(route('parent.claim'))->assertOk()->assertSee('NIS Anak');
});

test('route registrasi & verifikasi email sudah tidak ada', function () {
    expect(\Illuminate\Support\Facades\Route::has('parent.setup'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('parent.password.request'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('parent.password.email'))->toBeFalse();
});

// ---------------------------------------------------------------------------
// Jalur sukses
// ---------------------------------------------------------------------------

test('3 data cocok langsung membuat sesi login dan masuk dashboard', function () {
    $siswa = siswaF4(['nis' => '1001', 'date_of_birth' => '2015-05-10', 'phone' => '081234567890']);

    masukF4('1001')
        ->assertRedirect(route('parent.dashboard'))
        ->assertSessionHasNoErrors();

    // Sesi authenticated nyata (guard web), bukan sekadar flag.
    $this->assertAuthenticated();
    expect(auth()->user()->role)->toBe('parent')
        ->and(auth()->user()->is_portal_account)->toBeTrue();

    // Akun otomatis tertaut ke siswa.
    expect($siswa->fresh()->user_id)->toBe(auth()->id());

    // Tidak ada langkah setup/verifikasi email yang tersisa.
    expect(auth()->user()->email_verified_at)->not->toBeNull();

    $this->get(route('parent.dashboard'))->assertOk()->assertSee('Sisa Saldo');
});

test('siswa tanpa HP terdaftar tidak bisa diverifikasi', function () {
    siswaF4(['nis' => '1002', 'phone' => null]);

    masukF4('1002')->assertSessionHasErrors('nis');

    $this->assertGuest();
});

test('nomor HP dengan format +62 dan spasi tetap cocok', function () {
    siswaF4(['nis' => '1003', 'phone' => '+62 812-3456-7890']);

    masukF4('1003', '2015-05-10', '7890')->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});

test('tanggal lahir format DD/MM/YYYY juga diterima', function () {
    siswaF4(['nis' => '1004', 'date_of_birth' => '2015-05-10']);

    masukF4('1004', '10/05/2015')->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});

test('login kedua memakai akun portal yang sama', function () {
    siswaF4(['nis' => '1005']);

    masukF4('1005');
    $userId = auth()->id();
    auth()->logout();

    masukF4('1005');

    expect(auth()->id())->toBe($userId)
        ->and(User::where('is_portal_account', true)->count())->toBe(1);
});

// ---------------------------------------------------------------------------
// Jalur gagal — pesan seragam (anti enumeration)
// ---------------------------------------------------------------------------

test('NIS tidak ada ditolak dengan pesan seragam', function () {
    masukF4('TIDAK-ADA')->assertSessionHasErrors('nis');
    $this->assertGuest();
});

test('tanggal lahir salah ditolak', function () {
    siswaF4(['nis' => '1006']);

    masukF4('1006', '1999-01-01')->assertSessionHasErrors('nis');
    $this->assertGuest();
});

test('4 digit HP salah ditolak', function () {
    siswaF4(['nis' => '1007']);

    masukF4('1007', '2015-05-10', '0000')->assertSessionHasErrors('nis');
    $this->assertGuest();
});

test('pesan gagal identik untuk NIS salah, DOB salah, dan HP salah', function () {
    siswaF4(['nis' => '1008']);

    $pesan = fn () => session('errors')?->first('nis');

    // Setiap tes dilakukan dengan me-reset rate limiter (IP & NIS) agar komparasi teks berbasis attempt yang sama
    RateLimiter::clear('parent-claim-ip|127.0.0.1');
    RateLimiter::clear('parent-claim-nis|999999');
    RateLimiter::clear('parent-claim-nis|1008');
    masukF4('999999');
    $p1 = $pesan();

    RateLimiter::clear('parent-claim-ip|127.0.0.1');
    RateLimiter::clear('parent-claim-nis|999999');
    RateLimiter::clear('parent-claim-nis|1008');
    masukF4('1008', '1999-01-01');
    $p2 = $pesan();

    RateLimiter::clear('parent-claim-ip|127.0.0.1');
    RateLimiter::clear('parent-claim-nis|999999');
    RateLimiter::clear('parent-claim-nis|1008');
    masukF4('1008', '2015-05-10', '0000');
    $p3 = $pesan();

    expect($p1)->toBe($p2)->and($p2)->toBe($p3)->and($p1)->not->toBeNull();
    expect($p1)->toContain('Sisa kesempatan login: 9x lagi');
});

test('siswa nonaktif tidak bisa masuk', function () {
    siswaF4(['nis' => '1009', 'status' => 'inactive']);

    masukF4('1009')->assertSessionHasErrors('nis');
    $this->assertGuest();
});

// ---------------------------------------------------------------------------
// Rate limiter & lockout
// ---------------------------------------------------------------------------

test('10 percobaan gagal memicu lockout', function () {
    siswaF4(['nis' => '1010']);

    for ($i = 0; $i < 10; $i++) {
        masukF4('1010', '2015-05-10', '0000');
    }

    // Percobaan ke-11 (bahkan dengan data BENAR) tetap ditolak.
    masukF4('1010')->assertSessionHasErrors('nis');
    $this->assertGuest();

    expect(RateLimiter::tooManyAttempts('parent-claim-ip|127.0.0.1', 10))->toBeTrue();
});

test('percobaan tanpa centang reCAPTCHA tetap dihitung ke rate limiter', function () {
    config()->set('kantin.recaptcha.secret_key', 'rahasia-palsu');
    siswaF4(['nis' => '1011']);

    // 10x POST tanpa g-recaptcha-response → gagal validasi, tapi harus dihitung.
    for ($i = 0; $i < 10; $i++) {
        masukF4('1011');
    }

    expect(RateLimiter::tooManyAttempts('parent-claim-ip|127.0.0.1', 10))->toBeTrue();
});

// ---------------------------------------------------------------------------
// Audit log
// ---------------------------------------------------------------------------

test('percobaan sukses dan gagal tercatat di audit log', function () {
    siswaF4(['nis' => '1012']);

    masukF4('1012', '1999-01-01'); // gagal
    masukF4('1012');               // sukses

    expect(ParentClaimLog::where('nis', '1012')->count())->toBe(2)
        ->and(ParentClaimLog::where('status', 'success')->where('nis', '1012')->exists())->toBeTrue()
        ->and(ParentClaimLog::where('reason', 'dob_mismatch')->exists())->toBeTrue();
});

test('audit log tidak menyimpan tanggal lahir maupun nomor HP', function () {
    siswaF4(['nis' => '1013']);

    masukF4('1013', '1999-01-01');

    $log = ParentClaimLog::where('nis', '1013')->firstOrFail();
    $dump = json_encode($log->getAttributes());

    expect($dump)->not->toContain('1999-01-01')
        ->and($dump)->not->toContain('2015-05-10')
        ->and($dump)->not->toContain('7890');
});

// ---------------------------------------------------------------------------
// Banner verifikasi email hilang
// ---------------------------------------------------------------------------

test('dashboard tidak menampilkan peringatan email belum diverifikasi', function () {
    siswaF4(['nis' => '1014']);

    masukF4('1014');

    $this->get(route('parent.dashboard'))
        ->assertOk()
        ->assertDontSee('Email Anda belum diverifikasi')
        ->assertDontSee('Belum Verifikasi')
        ->assertDontSee('verifikasi email');
});

// ---------------------------------------------------------------------------
// Multi-anak
// ---------------------------------------------------------------------------

test('ortu dengan nomor HP sama dipakai ulang untuk anak kedua', function () {
    $kakak = siswaF4(['nis' => '1015', 'name' => 'Kakak', 'phone' => '081234567890']);
    $adik = siswaF4(['nis' => '1016', 'name' => 'Adik', 'phone' => '081234567890']);

    masukF4('1015');
    $userId = auth()->id();
    auth()->logout();

    masukF4('1016');

    expect(auth()->id())->toBe($userId);

    // Dashboard menampilkan kedua anak.
    $this->get(route('parent.dashboard'))
        ->assertOk()
        ->assertSee('Kakak')
        ->assertSee('Adik');
});

// ---------------------------------------------------------------------------
// Logout
// ---------------------------------------------------------------------------

test('logout mengakhiri sesi dan kembali ke halaman masuk', function () {
    siswaF4(['nis' => '1017']);
    masukF4('1017');

    $this->post(route('parent.logout'))
        ->assertRedirect(route('parent.login'));

    $this->assertGuest();
});
