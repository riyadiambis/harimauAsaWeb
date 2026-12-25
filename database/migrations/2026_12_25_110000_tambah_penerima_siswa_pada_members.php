<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->string('diterima_oleh', 150)->nullable();
            $table->string('diterima_sebagai')->nullable();
            $table->dateTime('diterima_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn(['diterima_oleh', 'diterima_sebagai', 'diterima_pada']));
    }
};
