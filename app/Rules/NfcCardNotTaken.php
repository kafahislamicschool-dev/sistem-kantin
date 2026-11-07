<?php

namespace App\Rules;

use App\Models\Student;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi kartu NFC tidak boleh dipakai siswa lain.
 *
 * KENAPA BUKAN `unique:students,nfc_card_id`:
 * pesan bawaan Laravel berbunyi "The nfc card id has already been taken."
 * — bahasa Inggris, dan tidak memberi tahu admin kartu itu milik SIAPA.
 * Di lapangan admin hanya melihat form kembali tanpa tahu sebabnya, lalu
 * mencoba lagi dengan kartu yang sama.
 *
 * Rule ini menggantinya dengan pesan Indonesia yang menyebut nama + NIS
 * siswa pemakai kartu, sehingga admin langsung tahu harus mencabut dari
 * siswa mana.
 *
 * Nomor HP SENGAJA TIDAK unik: satu orang tua boleh memakai nomor yang
 * sama untuk beberapa anak (nomor itu justru dipakai untuk login dan
 * mendeteksi saudara). Yang harus unik hanya kartu NFC.
 */
class NfcCardNotTaken implements ValidationRule
{
    public function __construct(private ?int $ignoreStudentId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $card = is_string($value) ? trim($value) : $value;

        // Kartu kosong = siswa belum punya kartu. Boleh, dan tidak boleh
        // dianggap bentrok dengan siswa lain yang juga belum punya kartu.
        if ($card === null || $card === '') {
            return;
        }

        $query = Student::query()->where('nfc_card_id', $card);

        if ($this->ignoreStudentId !== null) {
            $query->whereKeyNot($this->ignoreStudentId);
        }

        $pemilik = $query->first(['id', 'name', 'nis']);

        if ($pemilik === null) {
            return;
        }

        $identitas = $pemilik->nis
            ? "{$pemilik->name} (NIS {$pemilik->nis})"
            : $pemilik->name;

        $fail("Kartu NFC \"{$card}\" sudah dipakai oleh siswa {$identitas}. Satu kartu hanya boleh untuk satu siswa — cabut dulu kartu itu dari siswa tersebut bila ingin dipindahkan.");
    }
}
