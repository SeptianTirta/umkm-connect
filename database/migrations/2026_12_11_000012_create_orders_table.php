<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_group_code', 40)->index();
            $table->string('order_number', 50)->unique();
            $table->foreignId('business_id')->index()->constrained('businesses');
            $table->foreignId('customer_id')->index()->constrained('users');
            $table->enum('source_channel', ['marketplace', 'pos'])->default('marketplace');
            $table->decimal('total_amount', 15, 2);
            $table->enum('status', ['pending_payment', 'paid', 'processing', 'ready', 'completed', 'cancelled'])
                ->default('pending_payment')
                ->index();
            $table->text('shipping_address')->nullable();
            $table->text('customer_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
