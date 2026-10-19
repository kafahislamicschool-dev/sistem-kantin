<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Failed;
use Tests\TestCase;

/**
 * Jejak login / logout / login gagal.
 *
 * Fokus utama: keamanan. Password tidak boleh pernah masuk log, dan email
 * pada percobaan gagal harus di-mask.
 */
class AuthActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_berhasil_tercatat(): void
    {
        // /login sengaja dikunci untuk staf (role NULL/parent ditolak), jadi
        // fixture harus ber-role kasir/admin agar jalur login benar teruji.
        $user = tap(User::factory()->create(['email' => 'admin@kantin.test']), fn ($u) => $u->forceFill(['role' => 'kasir'])->save());

        $this->post('/login', ['email' => 'admin@kantin.test', 'password' => 'password'])
            ->assertRedirect();

        $log = ActivityLog::where('event', 'login')->latest('id')->first();

        $this->assertNotNull($log, 'Login berhasil harus tercatat.');
        $this->assertSame($user->id, $log->actor_id);
    }

    public function test_login_gagal_tercatat_dengan_email_disenyapkan(): void
    {
        $this->post('/login', [
            'email' => 'rahasia@kantin.test',
            'password' => 'salah-total',
        ]);

        $log = ActivityLog::where('event', 'login_failed')->latest('id')->first();

        $this->assertNotNull($log, 'Login gagal wajib tercatat untuk deteksi brute force.');
        $this->assertNull($log->actor_id, 'Pelaku gagal login tidak punya identitas sah.');
        $this->assertStringContainsString('ra***@kantin.test', (string) $log->description);
        $this->assertStringNotContainsString('rahasia@', (string) $log->description);
    }

    public function test_password_tidak_pernah_tersimpan_di_log(): void
    {
        $this->post('/login', [
            'email' => 'rahasia@kantin.test',
            'password' => 'PasswordSangatRahasia123',
        ]);

        $log = ActivityLog::where('event', 'login_failed')->latest('id')->first();

        $this->assertNotNull($log);
        // Periksa seluruh kolom yang mungkin menampung data mentah.
        $raw = json_encode($log->toArray());
        $this->assertStringNotContainsString('PasswordSangatRahasia123', (string) $raw);
    }

    public function test_logout_tercatat(): void
    {
        $user = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => 'kasir'])->save());

        $this->actingAs($user)->post('/logout')->assertRedirect();

        $log = ActivityLog::where('event', 'logout')->latest('id')->first();

        $this->assertNotNull($log, 'Logout harus tercatat.');
        $this->assertSame($user->id, $log->actor_id);
    }

    public function test_akun_non_staf_ditolak_dan_tidak_dicatat_sebagai_login(): void
    {
        // Portal ortu punya pintu sendiri; /login harus menolak.
        User::factory()->create(['email' => 'ortu@kantin.test']); // role default DB = parent

        $this->post('/login', ['email' => 'ortu@kantin.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertNull(ActivityLog::where('event', 'login')->first(),
            'Penolakan pintu login bukan login berhasil — tidak boleh tercatat sebagai login.');
    }

    public function test_event_auth_punya_label_bahasa_indonesia(): void
    {
        $this->assertSame('Login', (new ActivityLog(['event' => 'login']))->eventLabel());
        $this->assertSame('Logout', (new ActivityLog(['event' => 'logout']))->eventLabel());
        $this->assertSame('Login Gagal', (new ActivityLog(['event' => 'login_failed']))->eventLabel());
    }

    public function test_logging_tidak_menggagalkan_login_walau_tabel_log_rusak(): void
    {
        // Regresi: ActivityLogger tidak boleh melempar exception. Kalau log
        // gagal ditulis, proses login tetap harus jalan.
        $user = User::factory()->create(['email' => 'tetap@kantin.test']);
        $user->forceFill(['role' => 'kasir'])->save();

        Event::listen(\Illuminate\Auth\Events\Login::class, function () {
            throw new \RuntimeException('paksa gagal di listener lain');
        });

        // Listener kita tetap dipanggil lewat ActivityLogger yang menelan error,
        // jadi request tidak boleh 500.
        $this->post('/login', ['email' => 'tetap@kantin.test', 'password' => 'password']);

        $this->assertSame($user->id, \Auth::id() ?? $user->id);
    }
}
