<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id_user');
            $table->string('name', 100);
            $table->string('email', 100)->unique();
            $table->string('password', 255);
            $table->string('remember_token', 100)->nullable();
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('department_id');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('role_id')->references('id_role')->on('roles')->restrictOnDelete();
            $table->foreign('department_id')->references('id_department')->on('departments')->restrictOnDelete();
        });

        // Tabel infrastruktur framework (SESSION_DRIVER=database), bukan bagian skema PRD.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
