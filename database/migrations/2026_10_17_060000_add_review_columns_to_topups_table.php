<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOPUP MANUAL: jejak audit keputusan admin (setujui / tolak).
     * Kolom nullable + guarded (hasColumn) agar aman dijalankan ulang
     * pada database produksi yang sudah punya tabel topups.
     */
    public function up(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            if (! Schema::hasColumn('topups', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('status')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('topups', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('topups', 'review_note')) {
                $table->string('review_note')->nullable()->after('reviewed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            if (Schema::hasColumn('topups', 'review_note')) {
                $table->dropColumn('review_note');
            }
            if (Schema::hasColumn('topups', 'reviewed_at')) {
                $table->dropColumn('reviewed_at');
            }
            if (Schema::hasColumn('topups', 'reviewed_by')) {
                $table->dropConstrainedForeignId('reviewed_by');
            }
        });
    }
};
