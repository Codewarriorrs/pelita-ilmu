<?php

namespace App\Providers;

use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Permission;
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
        //
        Gate::policy(Permission::class, PermissionPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(\App\Models\Kelompok::class, \App\Policies\KelompokPolicy::class);
        Gate::policy(\App\Models\Siswa::class, \App\Policies\SiswaPolicy::class);
        Gate::policy(\App\Models\Pembayaran::class, \App\Policies\PembayaranPolicy::class);
        Gate::policy(\App\Models\Pendaftaran::class, \App\Policies\PendaftaranPolicy::class);
        Gate::policy(\App\Models\MataPelajaran::class, \App\Policies\MataPelajaranPolicy::class);
        Gate::policy(\App\Models\User::class, \App\Policies\UserPolicy::class);
        Gate::policy(\App\Models\JadwalKelompok::class, \App\Policies\JadwalKelompokPolicy::class);
        Gate::policy(\App\Models\DetailPresensi::class, \App\Policies\DetailPresensiPolicy::class);
        Gate::policy(\App\Models\Ruangan::class, \App\Policies\RuanganPolicy::class);

        // Listen to Login event to trigger Onboarding Tour on new login sessions
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            if ($event->user && !$event->user->hide_onboarding_tour) {
                session(['show_onboarding_tour' => true]);
            }
        });

        if (app()->environment('production') && str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        if (app()->isLocal()) {
            \Illuminate\Support\Facades\DB::listen(function ($query) {
                if ($query->time > 100) {
                    file_put_contents(
                        'php://stderr',
                        sprintf("[SLOW_QUERY] Time: %.2f ms | SQL: %s%s", $query->time, $query->sql, PHP_EOL)
                    );
                }
            });
        }

        \Illuminate\Database\Eloquent\Model::preventLazyLoading(! app()->isProduction());

        Select::configureUsing(fn (Select $select): Select => $select->native(false));
        SelectFilter::configureUsing(fn (SelectFilter $filter): SelectFilter => $filter->native(false));
    }
}
