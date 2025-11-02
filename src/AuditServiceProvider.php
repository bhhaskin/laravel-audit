<?php

declare(strict_types=1);

namespace LaravelAudit;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use LaravelAudit\Logging\AuditLogger;

class AuditServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any package services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/audit.php' => $this->configPath('audit.php'),
        ], 'laravel-audit-config');

        if (!class_exists('CreateAuditsTable')) {
            $timestamp = date('Y_m_d_His');

            $this->publishes([
                __DIR__ . '/../database/migrations/create_audits_table.php.stub' => $this->databasePath("migrations/{$timestamp}_create_audits_table.php"),
            ], 'laravel-audit-migrations');
        }

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/audit.php', 'audit');

        $this->app->singleton(AuditLogger::class, function (Container $app): AuditLogger {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('audit', []);

            return new AuditLogger($config);
        });
    }

    protected function configPath(string $path): string
    {
        return function_exists('config_path')
            ? config_path($path)
            : $this->app->basePath("config/{$path}");
    }

    protected function databasePath(string $path): string
    {
        return function_exists('database_path')
            ? database_path($path)
            : $this->app->basePath("database/{$path}");
    }
}
