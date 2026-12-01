<?php

namespace App\Actions;

use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UploadDropboxBackup
{
    public function handle(string $path): string
    {
        $credentials = config('services.dropbox');
        foreach (['app_key', 'app_secret', 'refresh_token'] as $key) {
            if (empty($credentials[$key])) {
                throw new RuntimeException('Configure DROPBOX_APP_KEY, DROPBOX_APP_SECRET and DROPBOX_REFRESH_TOKEN first.');
            }
        }

        $disk = Storage::disk('local');
        if (! preg_match('/\Abackups\/tracker-[a-zA-Z0-9-]+\.enc\z/', $path) || ! $disk->exists($path)) {
            throw new RuntimeException('Choose an existing encrypted tracker backup under backups/.');
        }

        $size = $disk->size($path);
        if ($size === 0 || $size > 150000000) {
            throw new RuntimeException('Dropbox upload requires a nonempty backup no larger than 150 MB.');
        }

        $token = Http::connectTimeout(10)->timeout(30)->asForm()
            ->post('https://api.dropbox.com/oauth2/token', [
                'grant_type' => 'refresh_token',
                'refresh_token' => $credentials['refresh_token'],
                'client_id' => $credentials['app_key'],
                'client_secret' => $credentials['app_secret'],
            ]);

        $accessToken = $token->json('access_token');
        if (! $token->successful() || ! is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('Dropbox authorization failed. Check the app credentials and refresh token.');
        }

        $remotePath = '/'.basename($path);
        $stream = $disk->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException('The local backup could not be read.');
        }
        $body = Utils::streamFor($stream);

        try {
            $response = Http::connectTimeout(10)->timeout(180)->withToken($accessToken)
                ->withHeaders(['Dropbox-API-Arg' => json_encode([
                    'path' => $remotePath,
                    'mode' => 'overwrite',
                    'autorename' => false,
                    'mute' => true,
                ], JSON_THROW_ON_ERROR)])
                ->withBody($body, 'application/octet-stream')
                ->post('https://content.dropboxapi.com/2/files/upload');
        } finally {
            $body->close();
        }

        if (! $response->successful() || $response->json('size') !== $size || $response->json('name') !== basename($path)) {
            throw new RuntimeException('Dropbox did not confirm the backup upload. The local file has been retained; check Dropbox access and quota, then retry.');
        }

        return $remotePath;
    }
}
