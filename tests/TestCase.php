<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as FrameworkTestCase;

abstract class TestCase extends FrameworkTestCase
{
    public function createApplication(): Application
    {
        // The base implementation is abstract on Laravel 10.
        if (version_compare(Application::VERSION, '11.0', '>=')) {
            return parent::createApplication();
        }

        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
