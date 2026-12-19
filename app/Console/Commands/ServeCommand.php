<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand as BaseServeCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ServeCommand extends BaseServeCommand
{
    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        // Windows cannot fork. Laravel 13 reads the worker count during initialization.
        if (PHP_OS_FAMILY === 'Windows') {
            unset($_ENV['PHP_CLI_SERVER_WORKERS'], $_SERVER['PHP_CLI_SERVER_WORKERS']);
            putenv('PHP_CLI_SERVER_WORKERS');
        }

        parent::initialize($input, $output);
    }

    protected function shouldPassThroughEnvironmentVariable($key): bool
    {
        return parent::shouldPassThroughEnvironmentVariable($key)
            || (PHP_OS_FAMILY === 'Windows' && in_array(strtoupper($key), ['PHPRC', 'TEKNONALAR_PHP_DIR'], true));
    }

    protected function serverCommand(): array
    {
        $command = parent::serverCommand();

        if (PHP_OS_FAMILY === 'Windows' && ! php_ini_loaded_file()) {
            array_splice($command, 1, 0, [
                '-c', base_path('scripts/php-dev.ini'),
                '-d', 'extension_dir='.dirname($command[0]).'/ext',
            ]);
        }

        return $command;
    }

}
