<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\WhatsappLog;
use App\Policies\ActivityPolicy;
use App\Policies\AdminPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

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
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Admin::class, AdminPolicy::class);

        Gate::before(function (mixed $user, string $ability, array $arguments = []): ?bool {
            if (! $user instanceof Admin) {
                return null;
            }

            $target = $arguments[0] ?? null;
            $isReadOnlyLogTarget = $target === Activity::class
                || $target instanceof Activity
                || $target === WhatsappLog::class
                || $target instanceof WhatsappLog;

            if ($isReadOnlyLogTarget && in_array($ability, ['create', 'update', 'delete', 'deleteAny'], true)) {
                return false;
            }

            $isAdminDeleteTarget = ($target === Admin::class || $target instanceof Admin)
                && in_array($ability, ['delete', 'deleteAny'], true);

            if ($isAdminDeleteTarget) {
                return null;
            }

            if ($user->hasRole('super_admin')) {
                return true;
            }

            if (! Role::where('guard_name', 'admin')->exists()) {
                return true;
            }

            return null;
        });
    }
}
