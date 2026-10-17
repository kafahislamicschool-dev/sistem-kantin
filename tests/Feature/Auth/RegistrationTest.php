<?php

/**
 * Registrasi publik DITUTUP PERMANEN (routes/auth.php): sistem kantin
 * tertutup, akun admin/kasir dibuat oleh admin, akun ortu lewat portal
 * 3-data. Test ini mengunci kontrak tersebut agar tidak ada yang
 * mengaktifkan kembali /register tanpa sengaja.
 */

test('halaman registrasi tidak tersedia', function () {
    $this->get('/register')->assertNotFound();
});

test('endpoint registrasi tidak menerima pendaftaran', function () {
    $this->post('/register', [
        'name' => 'Penyusup',
        'email' => 'penyusup@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    expect(\App\Models\User::where('email', 'penyusup@example.com')->exists())->toBeFalse();
});
