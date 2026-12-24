<?php
/**
 * jadpro-check.php — what stops JadPro from starting, without any secret.
 * Plain PHP (works even when Laravel cannot boot). Shows yes/no checks, the database
 * connection result (error code only) and the type of the last logged error.
 * Never prints a password, a user name or file contents.
 */
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

$base = dirname(__DIR__);
if (! is_file($base.'/artisan') && is_file(dirname(__DIR__, 2).'/artisan')) {
    $base = dirname(__DIR__, 2);
}
$mask = fn (string $p) => preg_replace('#^/home/[^/]+#', '~', $p);
$rows = [];
$row = function (string $label, $ok, string $note = '') use (&$rows) { $rows[] = [$label, $ok, $note]; };

$row('PHP '.PHP_VERSION, version_compare(PHP_VERSION, '8.2.0', '>='), 'يلزم 8.2 أو أحدث');
$row('مجلد البرنامج', is_file($base.'/artisan'), $mask($base));
$hasEnv = is_file($base.'/.env');
$row('ملف .env في مجلد البرنامج', $hasEnv);
$envFile = $hasEnv ? $base.'/.env' : null;
if (! $hasEnv && is_file($base.'/app/Support/EnvLocator.php')) {
    require_once $base.'/app/Support/EnvLocator.php';
    $found = \App\Support\EnvLocator::find($base);
    $row('نسخة .env قديمة وُجدت في الخادم', $found !== null, $found ? $mask($found) : 'لا توجد');
    $envFile = $found;
}
$env = [];
if ($envFile) {
    foreach (preg_split('/\R/', (string) @file_get_contents($envFile)) as $line) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*)\s*$/', $line, $m)) {
            $env[$m[1]] = trim($m[2], " \t\"'");
        }
    }
    $row('APP_KEY موجود', ($env['APP_KEY'] ?? '') !== '');
    $row('APP_DEBUG مطفأ', strtolower($env['APP_DEBUG'] ?? 'false') !== 'true');
}
$row('مكتبات PHP (vendor)', is_file($base.'/vendor/autoload.php'), 'composer install');
foreach (['storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache', 'storage/logs', 'bootstrap/cache'] as $d) {
    $row('الكتابة في '.$d, is_dir($base.'/'.$d) && is_writable($base.'/'.$d));
}
if (is_file($base.'/vendor/autoload.php')) {
    try {
        require_once $base.'/vendor/autoload.php';
        $row('تحميل كود البرنامج (App\\Support\\Website)', class_exists('App\\Support\\Website'), 'إن كان «لا»: composer dump-autoload');
    } catch (Throwable $e) {
        $row('تحميل المكتبات', false, get_class($e));
    }
}
if ($env) {
    try {
        $dsn = 'mysql:host='.($env['DB_HOST'] ?? 'localhost').';port='.($env['DB_PORT'] ?? '3306').';dbname='.($env['DB_DATABASE'] ?? '');
        $pdo = new PDO($dsn, $env['DB_USERNAME'] ?? '', $env['DB_PASSWORD'] ?? '', [PDO::ATTR_TIMEOUT => 5, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $row('الاتصال بقاعدة البيانات', true);
        $t = $pdo->query("SHOW TABLES LIKE 'site_courses'")->fetchColumn();
        $row('جداول قسم الموقع (site_courses)', (bool) $t, 'تُنشأ تلقائياً عند أول زيارة');
    } catch (Throwable $e) {
        $code = $e instanceof PDOException ? (string) ($e->errorInfo[1] ?? $e->getCode()) : get_class($e);
        $why = ['1045' => 'اسم المستخدم أو كلمة السر خطأ', '1049' => 'اسم قاعدة البيانات غير موجود', '2002' => 'الخادم DB_HOST لا يجيب', '1044' => 'المستخدم لا يملك صلاحية على القاعدة'][$code] ?? '';
        $row('الاتصال بقاعدة البيانات', false, 'رمز '.$code.($why ? ': '.$why : ''));
    }
}
// آخر خطأ مسجّل: نوعه ومكانه فقط
$log = $base.'/storage/logs/laravel.log';
$last = '';
if (is_file($log) && is_readable($log)) {
    $fh = fopen($log, 'rb');
    $size = filesize($log);
    fseek($fh, max(0, $size - 200000));
    $tail = (string) fread($fh, 200000);
    fclose($fh);
    if (preg_match_all('/^\[(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\] \w+\.(ERROR|CRITICAL|EMERGENCY|ALERT): (.{0,300})/m', $tail, $m, PREG_SET_ORDER)) {
        $e = end($m);
        $msg = preg_replace(["/'[^']*'/", '/"[^"]*"/', '/\S+@\S+/', '#/home/[^\s:)]+/#'], ["'…'", '"…"', '…@…', '…/'], $e[3]);
        $cls = '';
        if (preg_match_all('/"exception":"\[object\] \(([A-Za-z0-9\\\\]+)\(code: (\w+)\): .*? at (\/[^\s:]+):(\d+)\)/', $tail, $mm, PREG_SET_ORDER)) {
            $x = end($mm);
            $cls = stripslashes($x[1]).' (code '.$x[2].') في '.basename($x[3]).':'.$x[4];
        }
        $last = $e[1].' — '.mb_substr($msg, 0, 200).($cls ? ' — '.$cls : '');
    }
}
$row('آخر خطأ مسجّل', $last === '' ? true : null, $last !== '' ? $last : 'لا يوجد');
?><!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>فحص JadPro</title>
<style>body{font-family:Tahoma,Arial,sans-serif;background:#f1f5f9;margin:0;padding:24px;color:#0f172a}.b{max-width:760px;margin:auto;background:#fff;border-radius:14px;padding:20px;box-shadow:0 1px 3px #0001}table{width:100%;border-collapse:collapse}td{padding:9px 6px;border-bottom:1px solid #eef2f7;vertical-align:top;font-size:14px}td.s{width:34px;font-size:18px;text-align:center}small{color:#64748b;direction:ltr;unicode-bidi:plaintext;display:block;word-break:break-word}</style></head>
<body><div class="b"><h2 style="margin-top:0">فحص JadPro</h2>
<table><?php foreach ($rows as [$l, $ok, $n]): ?><tr><td class="s"><?= $ok === null ? '⚠️' : ($ok ? '✅' : '❌') ?></td><td><?= htmlspecialchars($l) ?><?php if ($n !== ''): ?><small><?= htmlspecialchars($n) ?></small><?php endif; ?></td></tr><?php endforeach; ?></table>
<p style="font-size:12px;color:#64748b">صوّر هذه الصفحة وأرسلها. لا تحتوي على أي كلمة سر.</p></div></body></html>
