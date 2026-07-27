<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('invoice_items')->cascadeOnDelete();

            // category = kategori romawi (I, II, III)
            // group    = sub-kelompok huruf (A, B, C)
            // item     = baris pekerjaan bernomor arab
            $table->string('type', 10);
            $table->integer('position')->default(0);
            $table->string('label', 255);

            $table->decimal('volume', 15, 2)->nullable();
            $table->string('unit', 20)->nullable();
            $table->decimal('unit_price', 18, 2)->nullable();

            // Hasil kalkulasi: volume x harga satuan untuk `item`,
            // atau total anak untuk `category`/`group`.
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('note', 255)->nullable();

            $table->timestamps();

            $table->index(['invoice_id', 'parent_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
