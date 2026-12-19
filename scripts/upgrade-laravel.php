<?php

// Run with "php scripts/upgrade-laravel.php" in the local Laragon checkout.
// Install and test in isolation before exchanging the dependency directories.
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || PHP_VERSION_ID < 80300) {
    exit(1);
}

$root = dirname(__DIR__);
chdir($root);
$php = [PHP_BINARY];
if (PHP_OS_FAMILY === 'Windows' && !php_ini_loaded_file()) {
    array_push($php, '-c', __DIR__.'/php-dev.ini', '-d', 'extension_dir='.dirname(PHP_BINARY).'/ext');
}
$composer = getenv('COMPOSER_PHAR') ?: dirname($root, 2).'/bin/composer/composer.phar';
if (!is_file($composer)) {
    fwrite(STDERR, "Set COMPOSER_PHAR to the full path of composer.phar.\n");
    exit(1);
}

function runPhp(array $args, string $cwd): void
{
    global $php;
    $process = proc_open([...$php, ...$args], [STDIN, STDOUT, STDERR], $pipes, $cwd);
    if (!$process || proc_close($process) !== 0) {
        throw new RuntimeException('Failed: '.implode(' ', $args));
    }
}

function moveDependency(string $from, string $to): void
{
    if (file_exists($to) || !rename($from, $to)) {
        throw new RuntimeException("Cannot move $from to $to");
    }
}

try {
    $manifest = json_decode(file_get_contents('composer.json'), true, 512, JSON_THROW_ON_ERROR);
    if (str_starts_with($manifest['require']['laravel/framework'], '^13.') && is_file('vendor/autoload.php')) {
        runPhp(['artisan', '--version'], $root);
        exit(0);
    }
    $manifest['require'] = array_replace($manifest['require'], [
        'php' => '^8.3',
        'laravel/framework' => '^13.47',
        'laravel/socialite' => '^5.33',
        'laravel/tinker' => '^3.0',
        'tymon/jwt-auth' => '^2.3.1',
    ]);
    $manifest['require-dev']['nunomaduro/collision'] = '^8.6';
    $manifest['require-dev']['phpunit/phpunit'] = '^12.5.12';
    unset($manifest['config']['platform']['php'], $manifest['extra']['branch-alias']);
    if (empty($manifest['config']['platform'])) {
        unset($manifest['config']['platform']);
    }

    $work = $root.'/storage/app/private/upgrade-'.bin2hex(random_bytes(4));
    $stage = $work.'/new';
    $backup = $work.'/old';
    mkdir($stage, 0775, true);
    mkdir($backup);
    echo "Upgrade workspace: $work\n";
    $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    file_put_contents("$stage/composer.json", $json."\n");
    foreach (['app', 'bootstrap/cache', 'database/seeders', 'database/factories', 'tests'] as $dir) {
        mkdir("$stage/$dir", 0775, true);
    }
    // Do not let a global Composer setting redirect the isolated install.
    putenv('COMPOSER');
    putenv('COMPOSER_VENDOR_DIR');
    runPhp([$composer, 'validate', '--no-plugins'], $stage);
    copy('composer.lock', "$stage/composer.lock");
    runPhp([$composer, 'update', '--no-plugins', '--no-scripts', '--no-autoloader', '--prefer-dist', '--no-interaction'], $stage);
    runPhp([$composer, 'check-platform-reqs', '--no-plugins'], $stage);
    runPhp([$composer, 'audit', '--no-plugins', '--locked'], $stage);

    // Use only source files, a temporary encryption key and an in-memory database.
    foreach (['app', 'config', 'database/factories', 'database/migrations', 'database/seeders',
        'resources/views', 'routes', 'tests/Feature', 'tests/Pkpl'] as $dir) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php' || $file->isLink()) {
                continue;
            }
            $target = $stage.'/'.$file->getPathname();
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }
            if (!copy($file->getPathname(), $target)) {
                throw new RuntimeException("Cannot copy $file");
            }
        }
    }
    foreach (['artisan', 'bootstrap/app.php', 'bootstrap/providers.php', 'bootstrap/cache/.gitignore',
        'tests/TestCase.php', 'phpunit.xml'] as $file) {
        copy($file, "$stage/$file");
    }
    foreach (['public', 'storage/logs', 'storage/framework/cache/data', 'storage/framework/sessions',
        'storage/framework/views', 'storage/framework/testing'] as $dir) {
        mkdir("$stage/$dir", 0775, true);
    }
    file_put_contents("$stage/.env", "APP_ENV=testing\nDB_CONNECTION=sqlite\nDB_DATABASE=:memory:\nAPP_KEY=base64:".base64_encode(random_bytes(32))."\n");
    runPhp([$composer, 'dump-autoload', '--no-plugins', '--no-scripts', '-o'], $stage);
    runPhp(['artisan', 'package:discover'], $stage);
    runPhp(['artisan', '--version'], $stage);
    runPhp(['artisan', 'route:list', '--except-vendor'], $stage);
    runPhp(['vendor/bin/phpunit', '--fail-on-empty-test-suite'], $stage);

    if (!is_file("$stage/vendor/autoload.php") || !is_file("$stage/bootstrap/cache/.gitignore")) {
        throw new RuntimeException('Incomplete installation.');
    }
    $saved = $installed = [];
    try {
        foreach (['composer.json', 'composer.lock', 'vendor', 'bootstrap/cache'] as $path) {
            moveDependency("$root/$path", "$backup/".basename($path));
            $saved[] = $path;
        }
        foreach ($saved as $path) {
            moveDependency("$stage/$path", "$root/$path");
            $installed[] = $path;
        }
        runPhp(['artisan', 'package:discover'], $root);
        runPhp(['artisan', '--version'], $root);
    } catch (Throwable $error) {
        foreach (array_reverse($installed) as $path) {
            moveDependency("$root/$path", "$stage/$path");
        }
        foreach (array_reverse($saved) as $path) {
            moveDependency("$backup/".basename($path), "$root/$path");
        }
        throw $error;
    }
    echo "Upgrade complete. Previous dependencies: $backup\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage()."\n");
    exit(1);
}
