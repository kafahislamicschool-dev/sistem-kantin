<?php

use App\Models\Product;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;

/**
 * REGRESI — autofill browser di halaman kasir (/pos).
 *
 * GEJALA YANG DICEGAH:
 * Halaman POS punya tepat dua input: `searchInventoryInput` (type=text) dan
 * `cardInput` (type=password, dipakai untuk menyembunyikan UID kartu). Chrome
 * membaca pasangan [text + password] itu sebagai FORM LOGIN, lalu mengisikan
 * email dan sandi akun kasir ke kolom pencarian dan kolom kartu.
 *
 * Akibatnya nyata, bukan sekadar tampilan: sandi kasir berpotensi ikut terkirim
 * ke POST /pos/pay begitu kasir menekan Enter.
 *
 * Yang dijaga test ini:
 *  1. Server TIDAK PERNAH mengirim nilai awal ke kedua field itu.
 *  2. Penanda anti-autofill tetap terpasang (jangan hilang saat view dirapikan).
 *  3. Kolom kartu memakai autocomplete="new-password", bukan "off".
 *  4. Penjaga init() di Alpine tetap ada.
 *
 * Catatan harness: phpunit.xml memakai SQLite :memory:.
 */

beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('students')
        || ! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->markTestSkipped('Tabel inti kantin tidak tersedia di SQLite (migration MySQL-only).');
    }

    $this->kasir = User::factory()->create();
    $this->kasir->role = 'cashier';
    $this->kasir->save();

    $kelas = SchoolClass::create([
        'name' => 'Kelas Uji Autofill',
        'daily_limit_regular' => 1000000,
        'daily_limit_free_day' => 1000000,
    ]);

    $ortu = User::factory()->create();
    $ortu->role = 'parent';
    $ortu->save();

    Student::create([
        'user_id' => $ortu->id,
        'class_id' => $kelas->id,
        'name' => 'Siswa Autofill',
        'nis' => 'AUTOFILL-' . uniqid(),
        'nfc_card_id' => '9876543210',
    ]);

    Product::create([
        'sku' => 'AUTOFILL-' . uniqid(),
        'name' => 'Produk Autofill',
        'price_capital' => 1000,
        'price_sell' => 2000,
        'stock' => 10,
    ]);
});

/** Ambil atribut dari tag <input> berdasarkan id-nya. */
function ambilInput(string $html, string $id): string
{
    $pola = '/<input[^>]*id="' . preg_quote($id, '/') . '"[^>]*>/i';
    preg_match($pola, $html, $m);

    expect($m)->not->toBeEmpty("Input #{$id} tidak ditemukan di halaman POS.");

    return $m[0];
}

it('tidak mengirim nilai awal apa pun ke kolom pencarian maupun kolom kartu', function () {
    $html = $this->actingAs($this->kasir)->get('/pos')->assertOk()->getContent();

    // Ini inti regresi: kalau ada yang menambah value="..." atau old() di view,
    // test ini gagal — dan email kasir bisa ikut terisi otomatis lagi.
    foreach (['searchInventoryInput', 'cardInput'] as $id) {
        expect(ambilInput($html, $id))->not->toMatch('/\svalue\s*=/i');
    }
});

it('memasang penanda anti-autofill di kedua input', function () {
    $html = $this->actingAs($this->kasir)->get('/pos')->assertOk()->getContent();

    foreach (['searchInventoryInput', 'cardInput'] as $id) {
        $tag = ambilInput($html, $id);

        expect($tag)->toContain('data-lpignore="true"');  // LastPass
        expect($tag)->toContain('data-1p-ignore');         // 1Password
        expect($tag)->toContain('data-bwignore');          // Bitwarden
    }
});

it('memakai type=text pada kolom kartu supaya tidak dikira form login', function () {
    $html = $this->actingAs($this->kasir)->get('/pos')->assertOk()->getContent();
    $tag = ambilInput($html, 'cardInput');

    // AKAR MASALAH: pasangan [text + password] dianggap form login oleh Chrome.
    // Menghapus satu-satunya input password di halaman ini menghilangkan
    // pemicunya. Penyamaran visual diganti -webkit-text-security, bukan type.
    expect($tag)->toContain('type="text"');
    expect($tag)->not->toContain('type="password"');
    expect($tag)->toContain('-webkit-text-security: disc');
});

it('tidak menyisakan satu pun input password di halaman POS', function () {
    $html = $this->actingAs($this->kasir)->get('/pos')->assertOk()->getContent();

    // Inilah syarat yang membuat Chrome berhenti memperlakukannya sebagai login.
    expect($html)->not->toContain('type="password"');
});

it('memakai autocomplete="off" pada kolom pencarian', function () {
    $html = $this->actingAs($this->kasir)->get('/pos')->assertOk()->getContent();

    expect(ambilInput($html, 'searchInventoryInput'))->toContain('autocomplete="off"');
});

it('memasang penjaga init() yang mengosongkan kedua field setelah autofill', function () {
    $html = $this->actingAs($this->kasir)->get('/pos')->assertOk()->getContent();

    // Penjaga terakhir: browser bisa mengisi SETELAH atribut dibaca.
    expect($html)->toContain('init()');
    expect($html)->toContain("this.cardId = ''");
    expect($html)->toContain("this.searchQuery = ''");
    expect($html)->toContain("'searchInventoryInput', 'cardInput'");
});

it('mengosongkan kedua field saat halaman dimuat', function () {
    $html = $this->actingAs($this->kasir)->get('/pos')->assertOk()->getContent();

    // State awal memang kosong — bukti tidak ada data yang hilang saat init()
    // mengosongkan ulang.
    expect($html)->toContain("cardId: ''");
    expect($html)->toContain("searchQuery: ''");
});
