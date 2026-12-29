<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 80)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('user_level_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_level_id')->constrained('user_levels')->cascadeOnDelete();
            $table->string('module', 50);
            $table->string('access', 10)->default('none');
            $table->timestamps();

            $table->unique(['user_level_id', 'module']);
            $table->index('module');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_level_permissions');
        Schema::dropIfExists('user_levels');
    }
};
