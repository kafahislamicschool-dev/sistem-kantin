<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Portal orang tua — halaman TAGIHAN (data milik aplikasi koperasi).
 *
 * BUG YANG DIKUNCI DI SINI (2026-11-07):
 * route-nya `parent/anak/{student}/tagihan`, tetapi `index()` dulu hanya
 * menerima `Request` dan memilih anak lewat query `?child_id` dengan
 * fallback `children->first()`. Akibatnya membuka tagihan anak KEDUA
 * selalu menampilkan tagihan anak PERTAMA — dan `authorizeChild()` tidak
 * pernah dipanggil di index(), sehingga id di URL tidak diverifikasi.
 *
 * Koneksi `koprasi_db` diganti ke sqlite in-memory di test supaya tidak
 * pernah menyentuh database koperasi sungguhan (read-only pun tetap
 * dihindari agar tes tidak bergantung pada data produksi).
 */
class ParentBillingChildSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Koneksi tagihan koperasi → sqlite in-memory terpisah.
        config()->set('database.connections.koprasi_db', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        DB::purge('koprasi_db');

        Schema::connection('koprasi_db')->create('invoices', function ($t) {
            $t->id();
            $t->string('invoice_number');
            $t->unsignedBigInteger('student_id');
            $t->string('student_name')->nullable();
            $t->string('class_name')->nullable();
            $t->string('periode');
            $t->decimal('total', 12, 2)->default(0);
            $t->decimal('total_cost', 12, 2)->default(0);
            $t->string('status')->default('posted');
            $t->date('due_date')->nullable();
            $t->timestamp('posted_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('catatan')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::connection('koprasi_db')->create('invoice_items', function ($t) {
            $t->id();
            $t->unsignedBigInteger('invoice_id');
            $t->string('program')->nullable();
            $t->string('keterangan')->nullable();
            $t->integer('qty')->default(1);
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->decimal('cost_price', 12, 2)->default(0);
            $t->decimal('subtotal', 12, 2)->default(0);
            $t->decimal('cost_total', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::connection('koprasi_db')->create('invoice_payments', function ($t) {
            $t->id();
            $t->unsignedBigInteger('invoice_id');
            $t->decimal('amount', 12, 2)->default(0);
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::connection('koprasi_db')->create('refunds', function ($t) {
            $t->id();
            $t->unsignedBigInteger('student_id');
            $t->string('periode')->nullable();
            $t->string('program')->nullable();
            $t->integer('absent_days')->default(0);
            $t->decimal('unit_price', 12, 2)->default(0);
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('status')->default('dihitung');
            $t->timestamp('transferred_at')->nullable();
            $t->timestamps();
        });
    }

    private function kelas(): SchoolClass
    {
        return SchoolClass::create([
            'name' => 'Kelas ' . uniqid(),
            'daily_limit_regular' => 100000,
            'daily_limit_free_day' => 100000,
        ]);
    }

    private function anak(?User $ortu, string $nama): Student
    {
        return Student::create([
            'class_id' => $this->kelas()->id,
            'name' => $nama,
            'nis' => 'NIS-' . uniqid(),
            'phone' => '0812' . random_int(10000000, 99999999),
            'date_of_birth' => '2015-05-10',
            'user_id' => $ortu?->id,
        ]);
    }

    private function ortu(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'parent', 'email_verified_at' => now()])->save();

        return $u;
    }

    private function tagihan(int $studentId, string $periode, float $total): int
    {
        return DB::connection('koprasi_db')->table('invoices')->insertGetId([
            'invoice_number' => 'INV/' . $periode . '/' . random_int(1000, 9999),
            'student_id' => $studentId,
            'student_name' => 'Snapshot',
            'class_name' => '1 SD',
            'periode' => $periode,
            'total' => $total,
            'total_cost' => $total / 2,
            'status' => 'posted',
            'due_date' => $periode . '-28',
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_tagihan_anak_kedua_menampilkan_tagihan_anak_kedua(): void
    {
        $ortu = $this->ortu();
        $kakak = $this->anak($ortu, 'Kakak');
        $adik = $this->anak($ortu, 'Adik');

        $this->tagihan($kakak->id, '2026-10', 300000);
        $this->tagihan($adik->id, '2026-10', 150000);

        $response = $this->actingAs($ortu)->get(route('parent.billing', $adik->id));

        $response->assertOk();
        $response->assertViewHas('selected', fn ($s) => $s->id === $adik->id);
        $response->assertViewHas('invoices', function ($invoices) use ($adik) {
            return $invoices->count() === 1
                && (int) $invoices->first()->student_id === $adik->id
                && (float) $invoices->first()->total === 150000.0;
        });
    }

    public function test_tagihan_anak_pertama_tetap_menampilkan_anak_pertama(): void
    {
        $ortu = $this->ortu();
        $kakak = $this->anak($ortu, 'Kakak');
        $adik = $this->anak($ortu, 'Adik');

        $this->tagihan($kakak->id, '2026-10', 300000);
        $this->tagihan($adik->id, '2026-10', 150000);

        $response = $this->actingAs($ortu)->get(route('parent.billing', $kakak->id));

        $response->assertOk();
        $response->assertViewHas('selected', fn ($s) => $s->id === $kakak->id);
        $response->assertViewHas('invoices', function ($invoices) use ($kakak) {
            return $invoices->count() === 1
                && (int) $invoices->first()->student_id === $kakak->id;
        });
    }

    public function test_ortu_tidak_bisa_membuka_tagihan_anak_orang_lain(): void
    {
        $ortu = $this->ortu();
        $anakSendiri = $this->anak($ortu, 'Anak Sendiri');
        $anakOrang = $this->anak(null, 'Anak Orang Lain');

        $this->tagihan($anakOrang->id, '2026-10', 500000);

        $this->actingAs($ortu)
            ->get(route('parent.billing', $anakOrang->id))
            ->assertForbidden();

        // Anak sendiri tetap boleh.
        $this->actingAs($ortu)
            ->get(route('parent.billing', $anakSendiri->id))
            ->assertOk();
    }

    public function test_rincian_tagihan_anak_lain_ditolak_403(): void
    {
        $ortu = $this->ortu();
        $anakOrang = $this->anak(null, 'Anak Orang Lain');
        $invoiceId = $this->tagihan($anakOrang->id, '2026-10', 500000);

        $this->actingAs($ortu)
            ->get(route('parent.billing.show', [$anakOrang->id, $invoiceId]))
            ->assertForbidden();
    }

    public function test_ringkasan_hanya_menghitung_tagihan_yang_menagih_uang(): void
    {
        $ortu = $this->ortu();
        $anak = $this->anak($ortu, 'Anak');

        $this->tagihan($anak->id, '2026-10', 300000);

        // Draft & void tidak boleh menambah angka "sisa".
        DB::connection('koprasi_db')->table('invoices')->insert([
            [
                'invoice_number' => 'INV/DRAFT', 'student_id' => $anak->id,
                'student_name' => 'X', 'class_name' => '1 SD', 'periode' => '2026-11',
                'total' => 999000, 'total_cost' => 0, 'status' => 'draft',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'invoice_number' => 'INV/VOID', 'student_id' => $anak->id,
                'student_name' => 'X', 'class_name' => '1 SD', 'periode' => '2026-11',
                'total' => 888000, 'total_cost' => 0, 'status' => 'void',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($ortu)->get(route('parent.billing', $anak->id));

        $response->assertOk();
        $response->assertViewHas('ringkasan', function ($r) {
            return (float) $r['total'] === 300000.0
                && (float) $r['sisa'] === 300000.0
                && $r['jumlah'] === 1;
        });
    }
}
