<?php

namespace App\Console\Commands;

use App\Actions\PostgresSnapshot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('tracker:backup')]
#[Description('Write an authenticated encrypted PostgreSQL snapshot to private local storage')]
class BackupTracker extends Command
{
    public function handle(PostgresSnapshot $postgres): int
    {
        config(['database.connections.backup_snapshot' => DB::connection()->getConfig()]);
        DB::purge('backup_snapshot');
        $connection = DB::connection('backup_snapshot');
        $snapshot = $connection->transaction(function () use ($postgres, $connection): array {
            $connection->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
            $export = $connection->selectOne('SELECT pg_export_snapshot() AS snapshot');
            $sql = $postgres->run('pg_dump', ['--dbname='.DB::connection()->getDatabaseName(), '--no-owner', '--no-privileges', '--format=p', '--snapshot='.$export->snapshot]);

            return ['version' => 1, 'source_database' => DB::connection()->getDatabaseName(), 'manifest' => $postgres->manifest($connection), 'sql' => $sql];
        });
        $path = 'backups/tracker-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.enc';
        Storage::disk('local')->put($path, Crypt::encryptString(json_encode($snapshot, JSON_THROW_ON_ERROR)));
        DB::table('system_health')->updateOrInsert(['key' => 'backup_created'], ['last_seen_at' => now(), 'status' => 'Local only']);
        $this->info('Encrypted local snapshot: '.$path);
        $this->warn('A local snapshot is not an off-host backup. Run a restore drill and configure approved off-host retention before production.');

        return self::SUCCESS;
    }
}
