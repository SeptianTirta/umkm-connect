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
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories');
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->enum('business_type', ['product', 'creative']);
            $table->text('description')->nullable();
            $table->text('address');
            $table->string('district', 100)->index();
            $table->string('city', 100)->index();
            $table->string('bank_name', 50)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_holder', 100)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->enum('verification_status', ['pending', 'approved', 'revision_required', 'rejected'])
                ->default('pending')
                ->index();
            $table->text('verification_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
