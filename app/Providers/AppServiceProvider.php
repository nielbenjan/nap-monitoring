<?php

namespace App\Providers;

use App\Filament\Auth\Responses\RoleAwareLogoutResponse;
use App\Mail\PhpMailerTransport;
use App\Models\Device;
use App\Models\Lcp;
use App\Models\Modem;
use App\Models\Nap;
use App\Models\Olt;
use App\Models\Package;
use App\Models\Role;
use App\Models\Subscriber;
use App\Models\SubscriberLoginHistory;
use App\Models\User;
use App\Observers\AuditableObserver;
use App\Services\LoginAttemptPolicy;
use App\Support\WindowsSafeFilesystem;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('files', WindowsSafeFilesystem::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.arrows');
        Paginator::defaultSimpleView('pagination.arrows');

        $this->app->bind(LogoutResponseContract::class, RoleAwareLogoutResponse::class);

        Table::configureUsing(fn (Table $table): Table => $table
            ->poll('5s')
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(100));

        $this->app->make('mail.manager')->extend('phpmailer', function (array $config): PhpMailerTransport {
            return new PhpMailerTransport($config);
        });

        Event::listen(Failed::class, function (Failed $event): void {
            app(LoginAttemptPolicy::class)->recordFailure($event->user instanceof User ? $event->user : null);
        });
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $timestamps = [];
                if (! $event->user->first_login_at) {
                    $timestamps['first_login_at'] = now();
                }
                if (! $event->user->password_changed_at) {
                    $timestamps['password_changed_at'] = now();
                }
                if ($timestamps !== []) {
                    $event->user->forceFill($timestamps)->save();
                }

                app(LoginAttemptPolicy::class)->recordSuccess($event->user);

                if ($event->user->role === 'SUBSCRIBER') {
                    SubscriberLoginHistory::query()->create([
                        'user_id' => $event->user->getKey(),
                        'ip_address' => request()->ip(),
                        'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
                        'logged_in_at' => now(),
                    ]);
                }
            }
        });

        foreach ([Device::class, Lcp::class, Modem::class, Nap::class, Olt::class, Package::class, Role::class, Subscriber::class, User::class] as $model) {
            $model::observe(AuditableObserver::class);
        }
    }
}
