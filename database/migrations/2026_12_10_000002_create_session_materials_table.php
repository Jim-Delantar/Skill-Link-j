<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Slides, notes, or links the mentor shares so learners can review after a session.
    public function up(): void
    {
        Schema::create('session_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_session_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('link')->nullable();       // e.g. Google Slides, GitHub, YouTube
            $table->string('file_path')->nullable();  // uploaded file (kept private)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_materials');
    }
};
