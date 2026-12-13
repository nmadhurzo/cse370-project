<?php

namespace App\Providers;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Order;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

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
        Paginator::useBootstrapFive();

        RateLimiter::for('register', fn (Request $request): Limit => Limit::perHour(10)->by($request->ip()));

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by(Str::transliterate(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            ));
        });

        View::composer('components.layouts.admin', function (ViewInstance $view): void {
            $view->with('pendingOrderCount', Order::query()->where('status', OrderStatus::Pending)->count());
        });

        View::composer('components.layouts.app', function (ViewInstance $view): void {
            $view->with([
                'navCategories' => Category::active()->orderBy('sort_order')->get(['id', 'name', 'slug']),
                'navDeliveryZones' => DeliveryZone::query()->where('is_active', true)->orderBy('charge')->get(),
                'cartCount' => auth()->user()?->cartItemCount() ?? 0,
            ]);
        });
    }
}
