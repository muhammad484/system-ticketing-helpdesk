<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_logs', function (Blueprint $table) {
            $table->bigIncrements('id_ticket_log');
            $table->unsignedBigInteger('ticket_id');
            // Nullable: aksi sistem (mis. auto-close) tidak punya pelaku
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('ticket_id')->references('id_ticket')->on('tickets')->cascadeOnDelete();
            $table->foreign('user_id')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_logs');
    }
};
