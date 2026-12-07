<?php

namespace App\Providers;

use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\TemporaryPermission;
use App\Observers\CmsNotificationObserver;
use App\Support\RoleCatalog;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(
            RoleCatalog::class,
            fn () => new RoleCatalog
        );
    }

    public function boot(): void
    {
        // Gunakan HTTPS jika alamat aplikasi dikonfigurasi dengan HTTPS.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
        foreach ([
            Document::class,
            DocumentRequest::class,
            TemporaryPermission::class,
        ] as $model) {
            $model::observe(CmsNotificationObserver::class);
        }

        $setupRoutes = base_path('routes/setup.php');

        if (is_file($setupRoutes)) {
            $this->loadRoutesFrom($setupRoutes);
        }

        $this->loadRoutesFrom(
            base_path('routes/cms.php')
        );
    }
}