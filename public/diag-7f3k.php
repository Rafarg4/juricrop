<?php
// Diagnostico temporal de despliegue. BORRAR despues de usar.
header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', '1');
error_reporting(E_ALL);

register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        echo "\n!!! FATAL: {$e['message']}\n    en {$e['file']}:{$e['line']}\n";
    }
});

$root = dirname(__DIR__);
echo "PHP: " . PHP_VERSION . " (" . PHP_SAPI . ")\n";
echo "Root: $root\n\n";

echo "== Extensiones ==\n";
foreach (['mbstring', 'intl', 'dom', 'xml', 'fileinfo', 'bcmath', 'ctype', 'tokenizer', 'openssl', 'pdo', 'pdo_mysql', 'curl', 'filter', 'json', 'iconv'] as $ext) {
    echo str_pad($ext, 12) . (extension_loaded($ext) ? "ok" : "FALTA") . "\n";
}

echo "\n== Archivos y permisos ==\n";
foreach (['.env', 'vendor/autoload.php', 'bootstrap/app.php', 'bootstrap/cache', 'storage', 'storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache/data', 'storage/logs'] as $p) {
    $f = "$root/$p";
    $info = file_exists($f) ? substr(sprintf('%o', fileperms($f)), -4) . (is_writable($f) ? ' escribible' : ' NO escribible') : 'NO EXISTE';
    echo str_pad($p, 30) . $info . "\n";
}
$cached = glob("$root/bootstrap/cache/*.php") ?: [];
echo "bootstrap/cache archivos: " . implode(', ', array_map('basename', $cached)) . "\n";

echo "\n== Arranque de Laravel (/login) ==\n";
try {
    require $root . '/vendor/autoload.php';
    $app = require $root . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $request = Illuminate\Http\Request::create('/login', 'GET');
    $response = $kernel->handle($request);
    echo "Status: " . $response->getStatusCode() . "\n";
    if (!empty($response->exception)) {
        $ex = $response->exception;
        echo "Excepcion: " . get_class($ex) . "\n" . $ex->getMessage() . "\n    en " . $ex->getFile() . ':' . $ex->getLine() . "\n";
        if ($ex->getPrevious()) {
            echo "Causa: " . $ex->getPrevious()->getMessage() . "\n";
        }
    } else {
        echo "Laravel respondio sin excepcion.\n";
    }
} catch (Throwable $ex) {
    echo "Excepcion: " . get_class($ex) . "\n" . $ex->getMessage() . "\n    en " . $ex->getFile() . ':' . $ex->getLine() . "\n";
}
