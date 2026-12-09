<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Proof that a mentor really knows a skill (certificate, portfolio, grades, experience).
    // An admin reviews each one. Approved credentials give the mentor a "Verified" badge for that skill.
    public function up(): void
    {
        Schema::create('mentor_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['certificate', 'portfolio', 'grades', 'experience', 'other']);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('link')->nullable();       // e.g. GitHub, Behance, online certificate URL
            $table->string('file_path')->nullable();  // uploaded image or PDF (kept private)
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('admin_note')->nullable();   // reason shown to the student when rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_credentials');
    }
};
