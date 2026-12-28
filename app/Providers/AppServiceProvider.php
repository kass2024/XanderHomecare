<?php

namespace App\Providers;

use App\Models\Inquiry;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SiteSetting::class, fn (): SiteSetting => SiteSetting::current());
    }

    public function boot(): void
    {
        View::composer(
            ['layouts.site', 'pages.home', 'components.contact-links', 'components.service-grid', 'survey.privacy', 'survey.form'],
            fn (BladeView $view) => $view->with('site', app(SiteSetting::class))
        );

        View::composer('layouts.admin', function (BladeView $view): void {
            $view->with('site', app(SiteSetting::class));
            if (auth()->check()) {
                $view->with('adminNewInquiriesCount', Inquiry::query()->where('status', 'new')->count());
            }
        });
    }
}
