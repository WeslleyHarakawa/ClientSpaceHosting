#!/bin/sh
# usage: scripts/bladelint.sh  (run in the app folder)
php${PHPV:-} -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$bad = 0; $tmp = tempnam(sys_get_temp_dir(), "blade");
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[1])) as $f) {
    if (! str_ends_with($f, ".blade.php")) continue;
    file_put_contents($tmp, Illuminate\Support\Facades\Blade::compileString(file_get_contents($f)));
    $out = []; exec(PHP_BINARY." -l ".escapeshellarg($tmp)." 2>&1", $out, $code);
    if ($code) { $bad++; echo $f, ": ", trim(implode(" ", $out)), PHP_EOL; }
}
unlink($tmp); echo "blade errors: $bad", PHP_EOL; exit($bad ? 1 : 0);
' "${1:-resources/views}"
