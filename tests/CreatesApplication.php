<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        if ($app->configurationIsCached()) {
            throw new RuntimeException('Tests refuse cached application configuration. Clear the workspace config cache before testing.');
        }

        $app->make(Kernel::class)->bootstrap();

        // Test the built assets, even while a dev server keeps `public/hot` in place.
        $app->make(Vite::class)->useHotFile(storage_path('framework/testing/vite.hot'));

        Hash::driver('bcrypt')->setRounds(4);

        return $app;
    }
}
