<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->string('file')->nullable();
            $table->decimal('price', 20, 2);
            $table->date('last_purchase')->nullable();
            $table->decimal('stock', 15, 3)->nullable();
            $table->string('payment_method');
            $table->string('status')->default('quoted')->index();
            $table->timestamps();

            $table->unique(['item_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_vendors');
    }
};
