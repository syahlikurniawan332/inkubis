<?php

namespace App\Providers;

use Google\Client as GoogleClient;
use Google\Service\Drive as GoogleDrive;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use League\Flysystem\Filesystem;
use Masbug\Flysystem\GoogleDriveAdapter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Storage::extend('google-folder-id', function ($app, array $config) {
            $folderId = trim((string) ($config['folderId'] ?? ''));

            if ($folderId === '') {
                throw new InvalidArgumentException('GOOGLE_DRIVE_FOLDER belum diisi dengan ID folder Google Drive.');
            }

            $client = new GoogleClient;
            $client->setClientId($config['clientId']);
            $client->setClientSecret($config['clientSecret']);
            $client->refreshToken($config['refreshToken']);

            $service = new GoogleDrive($client);
            $adapter = new GoogleDriveAdapter($service, null, [
                // Adapter Masbug menganggap argumen root biasa sebagai nama/path.
                // sharedFolderId membuat ID ini menjadi root Drive yang sebenarnya.
                'sharedFolderId' => $folderId,
                'useDisplayPaths' => true,
            ]);
            $filesystem = new Filesystem($adapter);

            return new FilesystemAdapter($filesystem, $adapter, $config);
        });

        Vite::prefetch(concurrency: 3);
    }
}
