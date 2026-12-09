<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Attendance: the mentor marks who really showed up. Only those can rate.
        // null = not marked yet, true = attended, false = absent.
        Schema::table('group_session_participants', function (Blueprint $table) {
            $table->boolean('attended')->nullable()->after('user_id');
        });

        // Reminders: remembers that the "starts in 1 hour" reminder was already sent.
        Schema::table('group_sessions', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('group_session_participants', function (Blueprint $table) {
            $table->dropColumn('attended');
        });

        Schema::table('group_sessions', function (Blueprint $table) {
            $table->dropColumn('reminder_sent_at');
        });
    }
};
