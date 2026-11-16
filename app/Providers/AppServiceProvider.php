<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserCanAccessAdmin;
use App\Services\Cart;
use App\Services\Settings;
use App\Services\StoreHours;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->singleton(StoreHours::class);
        $this->app->scoped(Cart::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Re-apply the admin guard on every Livewire update request coming from admin pages.
        Livewire::addPersistentMiddleware([EnsureUserCanAccessAdmin::class]);
    }
}
