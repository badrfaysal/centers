<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Cache;
use App\Models\AuditLog;
use App\Models\SessionSchedule;
use App\Models\Invoice;
use App\Models\ParentMessage;
use App\Models\Waitlist;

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
        Event::listen(Login::class, function ($event) {
            if (app()->runningInConsole() || !$event->user) {
                return;
            }
            // Prevent duplicate login spam within 10 minutes for the same user
            $recentLogin = AuditLog::where('user_id', $event->user->id)
                ->where('action', 'login')
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();
            if ($recentLogin) {
                return;
            }
            AuditLog::create([
                'user_id'    => $event->user->id,
                'action'     => 'login',
                'model_type' => null,
                'model_id'   => null,
                'old_values' => null,
                'new_values' => null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        Event::listen(Logout::class, function ($event) {
            if (app()->runningInConsole() || !$event->user) {
                return;
            }
            AuditLog::create([
                'user_id'    => $event->user->id,
                'action'     => 'logout',
                'model_type' => null,
                'model_id'   => null,
                'old_values' => null,
                'new_values' => null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        View::composer('*', function ($view) {
            $view->with('centerSettings', SettingController::getSettings());
        });

        // Real-time Cross-Portal Sync Bus: bump version automatically on any schedule/payment/message/waitlist change
        $bumpSync = function () {
            Cache::put('center_sync_version', (string) round(microtime(true) * 1000), 86400);
        };
        foreach ([SessionSchedule::class, Invoice::class, ParentMessage::class, Waitlist::class] as $syncModel) {
            $syncModel::saved($bumpSync);
            $syncModel::deleted($bumpSync);
        }
    }
}