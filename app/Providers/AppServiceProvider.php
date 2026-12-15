<?php

namespace App\Providers;

use App\Support\LockTables;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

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
        // Built files are linked from the root, without a host name, so cached
        // pages don't depend on the request that happened to build them.
        Vite::createAssetPathsUsing(fn (string $path): string => '/'.$path);

        Event::listen(MigrationsEnded::class, LockTables::class);
    }
}
