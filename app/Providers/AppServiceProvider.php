<?php
namespace App\Providers;

use App\Models\User;
use App\Services\BookingSchedule;
use App\Services\FacilityBookingClient;
use App\Services\Permissions\RoleAccess;
use App\Support\InterfaceResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BookingSchedule::class, FacilityBookingClient::class);
    }

    public function boot(): void
    {
        foreach (['manage-profile', 'view-own-bookings', 'manage-users', 'manage-facilities', 'manage-bookings', 'browse-facilities'] as $ability) {
            Gate::define($ability, fn (User $user) => app(RoleAccess::class)->allows($user, $ability));
        }

        RateLimiter::for('user-service', fn (Request $request) =>
            Limit::perMinute(60)->by($request->ip())->response(
                fn (Request $request, array $headers) =>
                    InterfaceResponse::make($request, 'F', 429, 'Too many requests.')->withHeaders($headers)
            )
        );

        Paginator::useBootstrapFive();
    }
}
