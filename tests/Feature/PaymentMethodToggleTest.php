<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Topup;
use App\Models\User;
use App\Support\PaymentMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * TOGGLE METODE PEMBAYARAN (menu Setting admin).
 *
 * Aturan yang dikunci di sini — semuanya keputusan pemilik sistem
 * 2026-11-08:
 *
 *  1. Metode NONAKTIF benar-benar mati: tidak tampil di portal ortu DAN
 *     permintaannya ditolak server (termasuk request langsung/curl).
 *  2. Kredensial gateway TIDAK dihapus saat dimatikan — yang dimatikan hanya
 *     pemanggilannya, jadi mengaktifkan kembali tidak perlu isi ulang kredensial.
 *  3. Minimal satu metode harus aktif; transfer manual tidak bisa dimatikan.
 *  4. Toggle hanya bisa diubah ADMIN — kasir & ortu ditolak.
 *  5. Hanya admin yang melihat menu Setting.
 */
class PaymentMethodToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Kredensial dummy: Doku dianggap SIAP secara teknis. Dengan begitu
        // test membuktikan bahwa yang menyembunyikan Doku adalah TOGGLE admin,
        // bukan kredensial yang kosong.
        config([
            'kantin.doku.client_id' => 'test-client',
            'kantin.doku.secret_key' => 'test-secret',
        ]);

        Http::fake([
            '*/checkout/v1/payment' => Http::response([
                'response' => [
                    'order' => ['invoice_number' => 'INV-TEST'],
                    'payment' => ['url' => 'https://staging.doku.com/checkout-link-v2/test'],
                    'payment_gateway' => ['payment_channel' => 'VA'],
                ],
            ], 200),
        ]);
    }

    // -----------------------------------------------------------------------
    // HELPER
    // -----------------------------------------------------------------------

    private function ortuDenganAnak(): array
    {
        $kelas = SchoolClass::create([
            'name' => 'Kelas ' . uniqid(),
            'daily_limit_regular' => 100000,
            'daily_limit_free_day' => 100000,
        ]);

        $ortu = User::factory()->create([
            'role' => 'parent',
            'is_portal_account' => true,
            'email' => null,
        ]);

        $siswa = Student::create([
            'class_id' => $kelas->id,
            'user_id' => $ortu->id,
            'name' => 'Anak ' . uniqid(),
            'nis' => 'NIS-' . uniqid(),
            'date_of_birth' => '2015-05-10',
            'phone' => '081234567890',
        ]);

        return [$ortu, $siswa];
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /** Simpan metode nonaktif langsung ke setting (meniru hasil simpan admin). */
    private function nonaktifkan(array $methods): void
    {
        $setting = Setting::first() ?? new Setting();
        $setting->app_name = 'Kantin Test';
        $setting->disabled_payment_methods = json_encode($methods);
        $setting->save();
    }

    // -----------------------------------------------------------------------
    // 1. GERBANG SERVER — metode mati harus DITOLAK, bukan sekadar disembunyikan
    // -----------------------------------------------------------------------

    public function test_metode_doku_yang_dinonaktifkan_ditolak_server(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->nonaktifkan(['doku']);

        $response = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'doku',
        ]);

        $response->assertSessionHas('error');

        // INTI: tidak ada tagihan yang tercipta sama sekali.
        $this->assertSame(0, Topup::where('student_id', $siswa->id)->count());
    }

    public function test_metode_manual_tetap_bisa_dipakai_saat_doku_mati(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->nonaktifkan(['doku']);

        $response = $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ]);

        $topup = Topup::where('student_id', $siswa->id)->first();

        $this->assertNotNull($topup, 'Topup manual harus tetap bisa diajukan.');
        $this->assertSame('pending_manual', $topup->payment_method);
        $response->assertRedirect(route('parent.topup.confirm', $topup));
    }

    public function test_metode_yang_tidak_dikenal_ditolak(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();

        $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'flip', // sudah dihapus dari sistem
        ])->assertSessionHasErrors('method');

        $this->assertSame(0, Topup::where('student_id', $siswa->id)->count());
    }

    // -----------------------------------------------------------------------
    // 2. TAMPILAN — metode mati tidak boleh muncul di portal ortu
    // -----------------------------------------------------------------------

    public function test_radio_doku_hilang_dari_form_saat_dinonaktifkan(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->nonaktifkan(['doku']);

        $html = $this->actingAs($ortu)->get(route('parent.topup', $siswa))
            ->assertOk()
            ->getContent();

        // Radio Doku tidak ada. TIDAK ada pesan "tidak tersedia" karena ini
        // keputusan admin (dimatikan), bukan gangguan teknis — ortu tidak perlu
        // diberi tahu soal hal yang bukan urusannya.
        $this->assertStringNotContainsString('value="doku"', $html);
        $this->assertStringNotContainsString('Pembayaran online sedang tidak tersedia', $html);
        $this->assertStringContainsString('value="pending_manual"', $html);
    }

    public function test_pesan_tidak_tersedia_muncul_saat_doku_aktif_tapi_kredensial_kosong(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();

        // Doku AKTIF menurut admin, tapi kredensial kosong -> memang gangguan
        // teknis. Inilah saatnya ortu diberi tahu.
        config([
            'kantin.doku.client_id' => '',
            'kantin.doku.secret_key' => '',
        ]);

        $html = $this->actingAs($ortu)->get(route('parent.topup', $siswa))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('value="doku"', $html);
        $this->assertStringContainsString('Pembayaran online sedang tidak tersedia', $html);
    }

    public function test_radio_doku_muncul_lagi_saat_diaktifkan(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->nonaktifkan([]); // semua aktif

        $html = $this->actingAs($ortu)->get(route('parent.topup', $siswa))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('value="doku"', $html);
        $this->assertStringNotContainsString('Pembayaran online sedang tidak tersedia', $html);
    }

    // -----------------------------------------------------------------------
    // 3. MENU SETTING — hanya admin, dan aturan minimal satu metode aktif
    // -----------------------------------------------------------------------

    public function test_admin_bisa_membuka_menu_setting(): void
    {
        $this->actingAs($this->admin())
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Metode Pembayaran Topup')
            // KEDUA metode bisa dihidup-matikan, termasuk transfer manual.
            ->assertSee('Transfer Manual')
            ->assertSee('Doku');
    }

    public function test_kasir_dan_ortu_tidak_bisa_membuka_menu_setting(): void
    {
        // IsAdmin melempar non-admin kembali ke POS (bukan 403) supaya
        // SweetAlert di mesin kasir bisa menyala. Yang penting: menu Setting
        // TIDAK PERNAH terbuka.
        $kasir = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($kasir)->get(route('settings.index'))
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('error');

        [$ortu] = $this->ortuDenganAnak();
        $this->actingAs($ortu)->get(route('settings.index'))
            ->assertRedirect(route('pos.index'));
    }

    public function test_kasir_tidak_bisa_mengubah_toggle_lewat_request_langsung(): void
    {
        Setting::create(['app_name' => 'Kantin Test']);

        // Request POST langsung (bukan lewat UI) tetap ditolak middleware.
        $kasir = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($kasir)->post(route('settings.update'), [
            'app_name' => 'Diubah Kasir',
            'enabled_methods' => [],
        ])->assertRedirect(route('pos.index'));

        $this->assertSame('Kantin Test', Setting::first()->app_name);
        $this->assertTrue(PaymentMethod::isEnabled('doku'));
    }

    public function test_admin_menonaktifkan_doku_tersimpan_di_setting(): void
    {
        Setting::create(['app_name' => 'Kantin Test', 'disabled_payment_methods' => null]);

        $this->actingAs($this->admin())->post(route('settings.update'), [
            'app_name' => 'Kantin Test',
            // Hanya manual yang dicentang -> Doku nonaktif.
            'enabled_methods' => ['pending_manual'],
        ])->assertSessionHasNoErrors();

        $this->assertFalse(PaymentMethod::isEnabled('doku'));
        $this->assertTrue(PaymentMethod::isEnabled('pending_manual'));
    }

    public function test_admin_mencentang_kedua_metode_menyimpan_semua_aktif(): void
    {
        Setting::create(['app_name' => 'Kantin Test']);

        $this->actingAs($this->admin())->post(route('settings.update'), [
            'app_name' => 'Kantin Test',
            'enabled_methods' => ['pending_manual', 'doku'],
        ])->assertSessionHasNoErrors();

        $this->assertTrue(PaymentMethod::isEnabled('doku'));
        $this->assertTrue(PaymentMethod::isEnabled('pending_manual'));
        $this->assertNull(Setting::first()->disabled_payment_methods);
    }

    public function test_tidak_bisa_menonaktifkan_semua_metode_sekaligus(): void
    {
        Setting::create(['app_name' => 'Kantin Test']);
        $this->nonaktifkan([]);

        // Request tanpa satu pun metode dicentang = admin mematikan semuanya.
        $this->actingAs($this->admin())->post(route('settings.update'), [
            'app_name' => 'Kantin Test',
            'enabled_methods' => [],
        ])->assertSessionHasErrors('enabled_methods');

        // Penyimpanan DITOLAK: kedua metode tetap seperti semula (aktif).
        $this->assertTrue(PaymentMethod::isEnabled('pending_manual'));
        $this->assertTrue(PaymentMethod::isEnabled('doku'));
    }

    public function test_transfer_manual_bisa_dinonaktifkan(): void
    {
        Setting::create(['app_name' => 'Kantin Test']);

        // Hanya Doku yang dicentang -> transfer manual MATI.
        $this->actingAs($this->admin())->post(route('settings.update'), [
            'app_name' => 'Kantin Test',
            'enabled_methods' => ['doku'],
        ])->assertSessionHasNoErrors();

        $this->assertFalse(PaymentMethod::isEnabled('pending_manual'));
        $this->assertTrue(PaymentMethod::isEnabled('doku'));
    }

    public function test_manual_yang_dinonaktifkan_ditolak_server_dan_hilang_dari_portal(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->nonaktifkan(['pending_manual']);

        // 1. Request langsung ke submit DITOLAK, tidak ada tagihan tercipta.
        $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'pending_manual',
        ])->assertSessionHas('error');

        $this->assertSame(0, Topup::where('student_id', $siswa->id)->count());

        // 2. Radio manual HILANG dari form; yang tersisa hanya Doku.
        $html = $this->actingAs($ortu)->get(route('parent.topup', $siswa))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('value="pending_manual"', $html);
        $this->assertStringContainsString('value="doku"', $html);
    }

    // -----------------------------------------------------------------------
    // 4. DATA RUSAK — tidak boleh menyalakan metode sendiri, tapi juga tidak
    //    boleh membuat aplikasi error.
    // -----------------------------------------------------------------------

    public function test_data_yang_mematikan_semua_metode_tidak_menyalakan_metode_sendiri(): void
    {
        $setting = Setting::create(['app_name' => 'Kantin Test']);
        // Semua metode dimatikan lewat sunting langsung database (melewati
        // validasi form). Sistem HARUS menghormatinya: tidak ada fallback
        // diam-diam ke transfer manual.
        $setting->forceFill(['disabled_payment_methods' => '["doku","pending_manual"]'])->save();

        $this->assertSame([], PaymentMethod::enabled());
        $this->assertFalse(PaymentMethod::isEnabled('pending_manual'));
        $this->assertFalse(PaymentMethod::isEnabled('doku'));
    }

    public function test_portal_menampilkan_pemberitahuan_saat_tidak_ada_metode_aktif(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();

        $setting = Setting::first() ?? new Setting();
        $setting->app_name = 'Kantin Test';
        $setting->forceFill(['disabled_payment_methods' => '["doku","pending_manual"]'])->save();

        $html = $this->actingAs($ortu)->get(route('parent.topup', $siswa))
            ->assertOk()
            ->getContent();

        // Tidak ada radio metode sama sekali + ada penjelasan.
        $this->assertStringNotContainsString('value="pending_manual"', $html);
        $this->assertStringNotContainsString('value="doku"', $html);
        $this->assertStringContainsString('Belum ada metode pembayaran yang diaktifkan admin', $html);
    }

    public function test_nilai_asing_di_setting_diabaikan(): void
    {
        $setting = Setting::create(['app_name' => 'Kantin Test']);
        // 'flip' & 'espay' sudah tidak ada di kode: tidak boleh mematikan apa pun.
        $setting->forceFill(['disabled_payment_methods' => '["flip","espay","ngawur"]'])->save();

        $this->assertTrue(PaymentMethod::isEnabled('doku'));
        $this->assertTrue(PaymentMethod::isEnabled('pending_manual'));
    }

    // -----------------------------------------------------------------------
    // 5. KREDENSIAL TIDAK DIHAPUS SAAT METODE DIMATIKAN
    // -----------------------------------------------------------------------

    public function test_kredensial_doku_tetap_ada_dan_langsung_dipakai_lagi_setelah_diaktifkan(): void
    {
        [$ortu, $siswa] = $this->ortuDenganAnak();
        $this->nonaktifkan(['doku']);

        // Saat mati: ditolak (lihat test di atas). Kredensial tetap utuh.
        $this->assertSame('test-client', config('kantin.doku.client_id'));
        $this->assertSame('test-secret', config('kantin.doku.secret_key'));

        // Admin mengaktifkan kembali -> langsung bisa dipakai tanpa isi ulang.
        $this->nonaktifkan([]);

        $this->actingAs($ortu)->post(route('parent.topup.submit', $siswa), [
            'amount' => 50000,
            'method' => 'doku',
        ]);

        $topup = Topup::where('student_id', $siswa->id)->first();
        $this->assertNotNull($topup, 'Doku harus bisa dipakai lagi setelah diaktifkan.');
        $this->assertSame('doku', $topup->payment_method);
    }
}
