<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedidos de orçamento (seção 8 e 10.2). Sem preço: o comercial responde fora do site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('protocol', 20)->unique();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('document', 20)->nullable();
            $table->string('email');
            $table->string('phone', 20);
            $table->string('city', 120);
            $table->char('state', 2);
            $table->text('message')->nullable();
            $table->json('elevator_data')->nullable();
            $table->string('status', 20)->default('new');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->json('source')->nullable();
            $table->timestamp('consent_at');
            $table->string('consent_ip', 45)->nullable();
            $table->text('consent_text');
            $table->text('internal_notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });

        Schema::create('quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name_snapshot');
            $table->string('sku_snapshot', 60)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('notes', 500)->nullable();
        });

        Schema::create('quote_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_request_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_attachments');
        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quote_requests');
    }
};
