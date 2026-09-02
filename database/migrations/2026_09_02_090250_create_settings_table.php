<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            // `key` reserved word di MySQL, jadi kuncinya bernama setting_key.
            $table->string('setting_key', 100)->primary();
            $table->json('value');
            // Sengaja tanpa created_at: baris pengaturan tidak pernah dibuat
            // ulang, hanya diperbarui.
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
