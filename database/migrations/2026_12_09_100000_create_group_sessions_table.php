<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A group study session: one mentor (host) teaching many students at once.
        Schema::create('group_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->string('topic');
            $table->text('description')->nullable();
            // Which expertise level the session is for. 'all' means anyone in the group can join.
            $table->enum('level', ['all', 'beginner', 'intermediate', 'advanced'])->default('all');
            $table->dateTime('scheduled_at');
            $table->enum('mode', ['online', 'in_person']);
            $table->string('location_or_link');
            $table->unsignedSmallInteger('max_participants')->default(10);
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamps();
        });

        // Who joined which group session.
        Schema::create('group_session_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['group_session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_session_participants');
        Schema::dropIfExists('group_sessions');
    }
};
