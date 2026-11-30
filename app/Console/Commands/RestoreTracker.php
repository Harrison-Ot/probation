<?php

namespace App\Console\Commands;

use App\Actions\PostgresSnapshot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('tracker:restore-drill {backup : Private backup path under backups/}')]
#[Description('Restore to a new isolated database ending _restore and compare domain records')]
class RestoreTracker extends Command
{
    public function handle(PostgresSnapshot $postgres): int
    {
        $path = $this->argument('backup');
        if (! str_starts_with($path, 'backups/') || ! str_ends_with($path, '.enc') || ! Storage::disk('local')->exists($path)) {
            $this->error('Choose an existing private encrypted backup under backups/.');

            return self::FAILURE;
        }
        $snapshot = json_decode(Crypt::decryptString(Storage::disk('local')->get($path)), true, 512, JSON_THROW_ON_ERROR);
        if (($snapshot['version'] ?? null) !== 1 || ($snapshot['source_database'] ?? null) !== DB::connection()->getDatabaseName()) {
            $this->error('This snapshot does not match the current application database.');

            return self::FAILURE;
        }
        $target = DB::connection()->getDatabaseName().'_restore';
        $started = microtime(true);
        $postgres->run('createdb', [$target]);
        $postgres->run('psql', ['--dbname='.$target, '--set=ON_ERROR_STOP=1', '--single-transaction'], $snapshot['sql']);
        $connection = DB::connection()->getConfig();
        $connection['database'] = $target;
        $connection['url'] = null;
        config(['database.connections.restore_drill' => $connection]);
        DB::purge('restore_drill');
        $manifest = $postgres->manifest(DB::connection('restore_drill'));
        DB::disconnect('restore_drill');
        if ($manifest !== $snapshot['manifest']) {
            $this->error('Restore verification did not match the source. Preserve the isolated database for investigation.');

            return self::FAILURE;
        }
        DB::table('system_health')->updateOrInsert(['key' => 'backup'], ['last_seen_at' => now(), 'status' => 'Local restore verified']);
        $this->info('Restore verified in '.$target.' in '.round(microtime(true) - $started, 2).' seconds.');
        $this->line(json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $this->warn('The drill database is retained. This command never overwrites an existing database.');

        return self::SUCCESS;
    }
}
