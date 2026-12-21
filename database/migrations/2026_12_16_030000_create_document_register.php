<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });

        Schema::create('processing_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('working_days');
            $table->boolean('is_active')->default(true);
        });

        Schema::create('holidays', function (Blueprint $table): void {
            $table->date('date')->primary();
            $table->string('name');
        });

        Schema::create('tracking_counters', function (Blueprint $table): void {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number');
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->string('tracking_number', 32)->unique();
            $table->char('qr_token', 48)->unique();
            $table->uuid('submission_key');
            $table->char('submission_fingerprint', 64);
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->unique(['registered_by', 'submission_key']);
            $table->foreignId('origin_office_id')->constrained('offices')->restrictOnDelete();
            $table->foreignId('holding_office_id')->constrained('offices')->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('processing_category_id')->constrained()->restrictOnDelete();
            $table->string('origin', 16);
            $table->string('sender')->nullable();
            $table->string('subject');
            $table->string('legacy_reference', 100)->nullable()->index();
            $table->string('lot_number', 100)->nullable();
            $table->string('tax_declaration_number', 100)->nullable();
            $table->string('property_location')->nullable();
            $table->text('remarks')->nullable();
            $table->string('priority', 16);
            $table->string('custody_status', 24)->default('on_hand');
            $table->string('work_stage', 32)->default('received');
            $table->date('received_on');
            $table->date('original_due_on');
            $table->date('due_on');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['origin_office_id', 'created_at']);
            $table->index(['holding_office_id', 'custody_status']);
            $table->index(['completed_at', 'due_on']);
        });

        Schema::create('document_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('office_id')->constrained()->restrictOnDelete();
            $table->string('action', 32);
            $table->json('details');
            $table->timestamp('occurred_at');
            $table->timestamp('created_at');
            $table->index(['document_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_events');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('tracking_counters');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('processing_categories');
        Schema::dropIfExists('document_types');
    }
};
