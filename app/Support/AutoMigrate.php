<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One-click deploys: Hostinger's Git «Deploy» button only copies the code, nobody
 * runs `php artisan migrate` afterwards. So the first web request after a deploy
 * that brought a new migration file runs the pending migrations itself.
 *
 * Cheap on every other request: it compares the newest migration file name with
 * the one recorded after the last successful run (storage/framework/schema-version).
 * Only one request migrates at a time (file lock); the others carry on unchanged.
 */
class AutoMigrate
{
    public static function runIfNeeded(): void
    {
        try {
            $files = glob(database_path('migrations/*.php')) ?: [];
            if ($files === []) {
                return;
            }
            $latest = basename(max($files));
            $marker = storage_path('framework/schema-version');
            if (is_file($marker) && trim((string) file_get_contents($marker)) === $latest) {
                return;
            }

            $lock = fopen(storage_path('framework/schema-migrate.lock'), 'c');
            if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
                return; // another request is migrating right now
            }
            try {
                $code = Artisan::call('migrate', ['--force' => true]);
                if ($code === 0) {
                    file_put_contents($marker, $latest);
                } else {
                    Log::error('[auto-migrate] migrate exited with '.$code.': '.Artisan::output());
                }
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        } catch (Throwable $e) {
            // Never take the whole app down for this: the pages that need the new
            // tables will fail on their own, everything else keeps working.
            Log::error('[auto-migrate] '.$e->getMessage());
        }
    }
}
