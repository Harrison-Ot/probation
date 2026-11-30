<?php

namespace App\Actions;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

class PostgresSnapshot
{
    /** @param array<int,string> $arguments */
    public function run(string $tool, array $arguments, ?string $input = null): string
    {
        $directory = config('tracker.postgres_bin');
        $binary = ($directory ? rtrim($directory, '/\\').DIRECTORY_SEPARATOR : '').$tool.(PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
        $connection = DB::connection()->getConfig();
        $command = [$binary, '--host='.$connection['host'], '--port='.$connection['port'], '--username='.$connection['username'], ...$arguments];
        $process = Process::timeout(120)->env(['PGPASSWORD' => $connection['password'] ?? '']);
        if ($input !== null) {
            $process->input($input);
        }
        $result = $process->run($command);
        if (! $result->successful()) {
            throw new \RuntimeException('PostgreSQL operation failed. Check database tools, credentials and the selected database.');
        }

        return $result->output();
    }

    /** @return array<string,array{count:int,sha256:string}> */
    public function manifest(Connection $connection): array
    {
        $manifest = [];
        foreach (['cases', 'hearings', 'report_tasks', 'checklist_items', 'reminder_events', 'audit_events', 'settings'] as $table) {
            $rows = $connection->table($table)->orderBy('id')->get();
            $manifest[$table] = ['count' => $rows->count(), 'sha256' => hash('sha256', $rows->toJson())];
        }

        return $manifest;
    }
}
