<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_notice_templates', function (Blueprint $table) {
            $table->id();
            $table->string('template_key')->unique();
            $table->string('channel', 20)->default('email');
            $table->string('locale', 10)->default('vi');
            $table->string('subject_template');
            $table->string('heading_template');
            $table->text('intro_template');
            $table->text('qr_intro_template')->nullable();
            $table->text('attachment_note_template')->nullable();
            $table->text('no_attachment_note_template')->nullable();
            $table->text('closing_template')->nullable();
            $table->text('signature_template')->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fee_notice_dispatches', function (Blueprint $table) {
            $table->id();
            $table->uuid('dispatch_key')->unique();
            $table->uuid('batch_key')->nullable()->index();
            $table->string('channel', 20)->default('email')->index();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('initiated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email');
            $table->string('status', 20)->default('queued')->index();
            $table->string('trigger_source', 50)->nullable()->index();
            $table->string('reminder_scope', 50)->nullable()->index();
            $table->string('template_key', 100)->nullable();
            $table->json('template_snapshot')->nullable();
            $table->decimal('remaining_amount', 12, 2)->default(0);
            $table->string('subject_snapshot')->nullable();
            $table->text('message_preview')->nullable();
            $table->timestamp('queued_at')->nullable()->index();
            $table->timestamp('processing_started_at')->nullable();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamp('failed_at')->nullable()->index();
            $table->text('error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_notice_dispatches');
        Schema::dropIfExists('fee_notice_templates');
    }
};
