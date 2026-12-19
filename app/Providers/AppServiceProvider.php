<?php

namespace App\Providers;

use App\Models\Profile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        View::composer('website.*', function ($view) {
            static $siteProfile;

            if ($siteProfile === null) {
                try {
                    $siteProfile = Schema::hasTable('profiles')
                        ? Profile::latest()->first()
                        : null;
                } catch (\Throwable $e) {
                    $siteProfile = null;
                }
            }

            $view->with('siteProfile', $siteProfile);
        });
    }
}