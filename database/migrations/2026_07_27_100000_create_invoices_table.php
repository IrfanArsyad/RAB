<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 150);
            $table->string('client_name', 150)->nullable();
            $table->string('client_address', 500)->nullable();
            $table->string('location', 150)->nullable();
            $table->date('issue_date');

            // Diskon disimpan sebagai tipe + nilai mentah supaya tetap bisa
            // ditampilkan apa adanya ("10%" vs "Rp 500.000") setelah dihitung.
            $table->string('discount_type', 10)->default('amount');
            $table->decimal('discount_value', 18, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);

            // Kolom hasil kalkulasi (denormalisasi) supaya listing tidak perlu
            // menjumlah ulang seluruh pohon item.
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('issue_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
