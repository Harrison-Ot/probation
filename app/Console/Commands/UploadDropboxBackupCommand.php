<?php

namespace App\Console\Commands;

use App\Actions\UploadDropboxBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

#[Signature('tracker:dropbox-upload {backup : Private encrypted tracker backup path under backups/}')]
#[Description('Upload an existing encrypted backup to the configured Dropbox app folder')]
class UploadDropboxBackupCommand extends Command
{
    public function handle(UploadDropboxBackup $upload): int
    {
        try {
            $path = $upload->handle($this->argument('backup'));
        } catch (ConnectionException) {
            $this->error('Dropbox connection failed. The local backup is retained; retry the upload.');

            return self::FAILURE;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Dropbox confirmed upload: '.$path);
        $this->line('Keep APP_KEY separately and verify recovery with tracker:restore-drill.');

        return self::SUCCESS;
    }
}
