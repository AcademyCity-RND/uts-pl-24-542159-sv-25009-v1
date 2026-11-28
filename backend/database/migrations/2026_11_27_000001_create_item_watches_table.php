<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk membuat tabel item_watches beserta constraint relasi dan unik.
     */
    public function up(): void
    {
        Schema::create('item_watches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lost_item_id')->constrained('lost_items')->cascadeOnDelete();
            $table->string('note', 150)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'lost_item_id'], 'item_watches_user_item_unique');
            $table->index('user_id');
        });
    }

    /**
     * Batalkan migrasi dengan menghapus tabel item_watches.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_watches');
    }
};
