<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A rating now belongs to EITHER a one-on-one session OR a group session.
    public function up(): void
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->foreignId('skill_session_id')->nullable()->change();
            $table->foreignId('group_session_id')->nullable()->after('skill_session_id')
                ->constrained()->cascadeOnDelete();

            // Each participant can rate a group session only once.
            $table->unique(['group_session_id', 'rater_id']);
        });
    }

    public function down(): void
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->dropUnique(['group_session_id', 'rater_id']);
            $table->dropConstrainedForeignId('group_session_id');
        });
    }
};
