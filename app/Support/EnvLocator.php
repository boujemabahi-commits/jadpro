<?php

namespace App\Support;

/**
 * Finds this app's .env when the project folder has none (see bootstrap/app.php).
 * Plain PHP: it runs before the framework boots.
 */
class EnvLocator
{
    /** Absolute path of the .env to use instead of <base>/.env, or null to keep the default. */
    public static function find(string $base): ?string
    {
        if (is_file($base.'/.env')) {
            return null;
        }
        foreach (self::candidates($base) as $file) {
            if (self::isJadProEnv($file)) {
                return $file;
            }
        }

        return null;
    }

    /** @return list<string> where a JadPro .env may be, most likely first */
    public static function candidates(string $base): array
    {
        $up1 = dirname($base);
        $up2 = dirname($base, 2);
        $up3 = dirname($base, 3);
        $list = [
            $up1.'/jadpro.env',
            $base.'/.env.backup', $base.'/.env.bak', $base.'/.env.save', $base.'/.env.old',
        ];
        foreach ([$up1.'/*/.env', $up1.'/*/*/.env', $up2.'/*/.env', $up2.'/*/*/.env', $up3.'/*/.env'] as $pattern) {
            foreach (glob($pattern) ?: [] as $f) {
                $list[] = $f;
            }
        }
        $real = realpath($base) ?: $base;

        return array_values(array_unique(array_filter($list, fn ($f) => dirname(realpath($f) ?: $f) !== $real)));
    }

    /** A real JadPro production .env: MySQL credentials, an app key, and JadPro's name or URL. */
    public static function isJadProEnv(string $file): bool
    {
        if (! is_file($file) || ! is_readable($file) || filesize($file) > 65536) {
            return false;
        }
        $c = (string) @file_get_contents($file);

        return preg_match('/^APP_KEY=\S+/m', $c)
            && preg_match('/^DB_DATABASE=\S+/m', $c)
            && ! preg_match('/^DB_CONNECTION=sqlite/m', $c)
            && (preg_match('/^APP_NAME=["\']?(JadPro|TASYIIR)/mi', $c) || str_contains($c, 'jadpro.dentalhubmaroc.com'));
    }
}
