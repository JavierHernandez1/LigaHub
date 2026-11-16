<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite's native ALTER preserves the named CHECK constraints on fixtures.
        DB::statement('ALTER TABLE fixtures ADD COLUMN referee_id INTEGER REFERENCES users(id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE players ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE SET NULL');

        Schema::table('fixtures', function (Blueprint $table): void {
            $table->index('referee_id');
        });

        Schema::table('players', function (Blueprint $table): void {
            $table->unique('user_id');
        });

        Schema::create('team_coach', function (Blueprint $table): void {
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['team_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_coach');

        Schema::table('players', function (Blueprint $table): void {
            $table->dropUnique(['user_id']);
        });

        Schema::table('fixtures', function (Blueprint $table): void {
            $table->dropIndex(['referee_id']);
        });

        DB::statement('ALTER TABLE players DROP COLUMN user_id');
        DB::statement('ALTER TABLE fixtures DROP COLUMN referee_id');
    }
};
