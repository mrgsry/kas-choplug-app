<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->string('name', 80)->nullable()->after('id');
            $table->boolean('is_default')->default(false)->after('is_enabled');
            $table->index('is_default');
        });

        // Baris lama (sebelum multi profil) menjadi profil default.
        if (DB::table('ai_settings')->exists()) {
            DB::table('ai_settings')->whereNull('name')->update(['name' => 'Profil Utama']);
            $firstId = DB::table('ai_settings')->orderBy('id')->value('id');
            DB::table('ai_settings')->where('id', $firstId)->update(['is_default' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropIndex(['is_default']);
            $table->dropColumn(['name', 'is_default']);
        });
    }
};
