<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CHECKS = [
        ', CONSTRAINT fixtures_distinct_teams CHECK (home_team_id <> away_team_id)',
        ', CONSTRAINT fixtures_complete_score CHECK ((home_score IS NULL) = (away_score IS NULL))',
    ];

    public $withinTransaction = false;

    public function up(): void
    {
        $this->rebuild(true);
    }

    public function down(): void
    {
        $this->rebuild(false);
    }

    private function rebuild(bool $addChecks): void
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || $db->transactionLevel() !== 0) {
            throw new RuntimeException('Fixture integrity migration requires SQLite outside an existing transaction.');
        }

        $schema = $db->getSchemaBuilder();
        $foreignKeysEnabled = (bool) $db->selectOne('PRAGMA foreign_keys')->foreign_keys;
        $schema->disableForeignKeyConstraints();

        try {
            $db->transaction(function () use ($db, $addChecks): void {
                if ($addChecks) {
                    $invalidId = $db->table('fixtures')
                        ->whereRaw('home_team_id = away_team_id OR (home_score IS NULL) <> (away_score IS NULL)')
                        ->value('id');

                    if ($invalidId !== null) {
                        throw new RuntimeException("Fixture {$invalidId} violates the integrity rules. Correct the record and retry.");
                    }
                }

                $definition = $db->table('sqlite_master')->where('type', 'table')
                    ->where('name', 'fixtures')->value('sql');
                $dependentSql = $db->table('sqlite_master')->where('tbl_name', 'fixtures')
                    ->whereIn('type', ['index', 'trigger'])->whereNotNull('sql')->pluck('sql');
                $sequence = $db->table('sqlite_sequence')->where('name', 'fixtures')->value('seq');
                $replacement = preg_replace('/^CREATE TABLE "fixtures"/i', 'CREATE TABLE "fixtures_rebuild"', $definition, 1, $replaced);
                if ($replaced !== 1 || ! str_ends_with($replacement, ')')) {
                    throw new RuntimeException('Unexpected SQLite definition for fixtures.');
                }

                $replacement = $addChecks
                    ? substr($replacement, 0, -1).implode('', self::CHECKS).')'
                    : str_replace(self::CHECKS, '', $replacement);

                // SQLite requires rebuilding the table to add or remove a table CHECK.
                $db->statement($replacement);
                $db->statement('INSERT INTO fixtures_rebuild SELECT * FROM fixtures');
                $db->statement('DROP TABLE fixtures');
                $db->statement('ALTER TABLE fixtures_rebuild RENAME TO fixtures');
                if ($sequence !== null) {
                    $db->table('sqlite_sequence')->updateOrInsert(['name' => 'fixtures'], ['seq' => $sequence]);
                }
                foreach ($dependentSql as $sql) {
                    $db->statement($sql);
                }

                if ($db->select('PRAGMA foreign_key_check') !== []) {
                    throw new RuntimeException('Foreign key verification failed while rebuilding fixtures.');
                }
            });
        } finally {
            if ($foreignKeysEnabled) {
                $schema->enableForeignKeyConstraints();
            }
        }
    }
};
