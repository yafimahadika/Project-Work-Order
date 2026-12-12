<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_complaints')) {
            return;
        }

        Schema::create('whatsapp_complaints', function (Blueprint $table) {
            $table->id();
            $table->string('external_reference', 100)->unique();
            $table->string('sender_phone', 30)->index();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete();
            $table->json('payload');
            $table->string('photo_path')->nullable();
            $table->string('status', 30)->default('received')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Repair migration intentionally keeps intake data if rolled back.
    }
};
