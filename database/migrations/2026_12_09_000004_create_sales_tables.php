<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_categories', function (Blueprint $table) {
            $table->id();
            $table->morphs('categorizable');
            $table->enum('category', ['gratis', 'satuan', 'bundling', 'bulanan', 'tahunan']);
            $table->timestamps();
            $table->unique(['categorizable_type', 'categorizable_id', 'category'], 'access_categories_unique');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['single', 'bundle', 'monthly', 'yearly']);
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('price')->nullable();
            $table->unsignedInteger('proposed_price')->nullable();
            $table->enum('price_status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu')->index();
            $table->foreignId('created_by')->constrained('users');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->morphs('item');
            $table->timestamps();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name');
            $table->string('account_number');
            $table->string('holder_name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->unsignedInteger('amount');
            $table->foreignId('bank_account_id')->constrained();
            $table->enum('status', ['menunggu_bukti', 'menunggu_verifikasi', 'diverifikasi', 'ditolak', 'kedaluwarsa'])->default('menunggu_bukti');
            $table->string('proof_path')->nullable();
            $table->timestamp('expires_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('reject_note')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });

        Schema::create('entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('scope', ['item', 'monthly', 'yearly']);
            $table->nullableMorphs('item');
            $table->enum('source', ['order', 'admin']);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->enum('status', ['aktif', 'habis', 'ditutup'])->default('aktif');
            $table->timestamps();
            $table->index(['user_id', 'status', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entitlements');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('product_items');
        Schema::dropIfExists('products');
        Schema::dropIfExists('access_categories');
    }
};
