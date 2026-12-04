<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configureModels();
        $this->configureDatabase();
        $this->configureDatesAndUrls();
        $this->configureLivewire();
    }

    private function configureLivewire(): void
    {
        Livewire::forceAssetInjection();
    }

    private function configureModels(): void
    {
        Model::shouldBeStrict(! app()->isProduction());
    }

    private function configureDatabase(): void
    {
        DB::prohibitDestructiveCommands(app()->isProduction());
    }

    private function configureDatesAndUrls(): void
    {
        Date::use(CarbonImmutable::class);

        if (app()->isProduction() || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }
    }
}
