<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->enum('tipe', ['artikel', 'pengumuman']);
            $table->string('judul', 150);
            $table->string('slug', 170)->unique();
            $table->string('ringkasan', 300)->nullable();
            $table->longText('konten');
            $table->string('cover_path')->nullable();
            $table->enum('status', ['draft', 'terbit'])->default('draft');
            $table->enum('visibilitas', ['publik', 'anggota'])->default('publik');
            $table->boolean('penting')->default(false);
            $table->date('expired_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tipe', 'status', 'visibilitas']);
        });

        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('path_thumb');
            $table->string('keterangan', 200);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
        Schema::dropIfExists('posts');
    }
};
