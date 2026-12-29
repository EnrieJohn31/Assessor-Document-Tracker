<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_reasons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            // Reasons without an office are offered to every office.
            $table->foreignId('office_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });

        Schema::create('transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_office_id')->constrained('offices')->restrictOnDelete();
            $table->foreignId('to_office_id')->constrained('offices')->restrictOnDelete();
            $table->string('status', 24)->default('in_transit');
            $table->string('note', 1000)->nullable();
            $table->foreignId('sent_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('sent_at');
            $table->foreignId('returned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->string('return_note', 1000)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('resolved_at')->nullable();
            // Holds the document ID only while the transfer is unresolved, so a document has at most one open transfer.
            $table->unsignedBigInteger('open_document_id')->nullable()
                ->virtualAs("CASE WHEN status IN ('in_transit', 'return_pending') THEN document_id ELSE NULL END")->unique();
            $table->index(['to_office_id', 'status']);
            $table->index(['from_office_id', 'status']);
        });

        Schema::create('transfer_reasons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transfer_id')->constrained()->restrictOnDelete();
            $table->foreignId('return_reason_id')->constrained()->restrictOnDelete();
            // The wording at the time of the return. Later edits to the checklist leave it alone.
            $table->string('reason');
            $table->unique(['transfer_id', 'return_reason_id']);
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->string('final_outcome', 24)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->dropColumn('final_outcome');
        });
        Schema::dropIfExists('transfer_reasons');
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('return_reasons');
    }
};
