<?php

namespace NativePHP\SecureStorageFaker;

use Illuminate\Support\ServiceProvider;
use NativePHP\SecureStorageFaker\Facades\SecureStorage as SecureStorageFacade;

class SecureStorageFakerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        // Register the SecureStorageManager as a singleton
        $this->app->singleton(SecureStorageManager::class, function ($app) {
            return new SecureStorageManager();
        });

        // Register the SecureStorageFaker as a singleton
        $this->app->singleton(SecureStorageFaker::class, function ($app) {
            return new SecureStorageFaker();
        });

        // Alias the services
        $this->app->alias(SecureStorageManager::class, 'secure-storage-manager');
        $this->app->alias(SecureStorageFaker::class, 'secure-storage-faker');
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        // Always create the alias to override the native class
        // This allows our faker implementation to take precedence
        if (!class_exists('Native\Mobile\Facades\SecureStorage', false)) {
            class_alias(SecureStorageFacade::class, 'Native\Mobile\Facades\SecureStorage');
        }
        
        // Publish configuration file
        $this->publishes([
            __DIR__.'/../config/secure-storage-faker.php' => config_path('secure-storage-faker.php'),
        ], 'config');
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [
            SecureStorageManager::class,
            SecureStorageFaker::class,
            'secure-storage-manager',
            'secure-storage-faker',
        ];
    }
}
