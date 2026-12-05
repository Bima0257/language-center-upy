<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_kontak', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nama', 100);
            $table->string('email', 150);
            $table->string('subjek', 50);
            $table->text('pesan');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index('dibaca_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_kontak');
    }
};
