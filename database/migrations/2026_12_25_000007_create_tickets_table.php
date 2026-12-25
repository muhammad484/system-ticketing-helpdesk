<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->bigIncrements('id_ticket');
            $table->string('ticket_code', 100)->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('assigned_id')->nullable();
            $table->unsignedInteger('category_id');
            $table->string('subject', 200);
            $table->text('description');
            $table->unsignedInteger('priority_id');
            $table->unsignedInteger('status_id');
            $table->string('attachment', 100)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('assigned_id')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('category_id')->references('id_categories')->on('categories')->restrictOnDelete();
            $table->foreign('priority_id')->references('id_priority')->on('priority')->restrictOnDelete();
            $table->foreign('status_id')->references('id_status')->on('status')->restrictOnDelete();

            // Index pendukung filter daftar tiket (NFR performa)
            $table->index('created_at');
            $table->index(['status_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
