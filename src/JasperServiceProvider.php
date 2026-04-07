<?php

namespace Mdigi\LaravelJasper;

use Illuminate\Support\ServiceProvider;
use Mdigi\LaravelJasper\Contracts\JasperClientInterface;
use Mdigi\LaravelJasper\Http\JasperHttpClient;
use Mdigi\LaravelJasper\Services\JasperReportService;

class JasperServiceProvider extends ServiceProvider
{
    public const CONTAINER_KEY = 'jasper.client';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/jasper.php', 'jasper');

        $this->app->singleton(self::CONTAINER_KEY, function ($app) {
            $config = $app['config']->get('jasper', []);
            $httpClient = new JasperHttpClient($config);

            return new JasperReportService($httpClient, $config);
        });

        $this->app->bind(JasperClientInterface::class, function ($app) {
            return $app->make(self::CONTAINER_KEY);
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/jasper.php' => $this->app->configPath('jasper.php'),
        ], 'jasper-config');
    }
}

