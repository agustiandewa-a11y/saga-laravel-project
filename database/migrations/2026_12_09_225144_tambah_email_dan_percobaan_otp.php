<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Email untuk menerima kode OTP lupa kata sandi (hanya owner yang memakai)
        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 100)->nullable()->unique()->after('username');
        });

        // Hitungan kode OTP yang salah dimasukkan (maksimal 5 kali)
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->unsignedTinyInteger('percobaan')->default(0)->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dropColumn('percobaan');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn('email');
        });
    }
};