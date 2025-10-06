<?php

namespace NativePHP\SecureStorageFaker;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Faker implementation of NativePHP SecureStorage for web compatibility
 * 
 * This class provides the same interface as the native SecureStorage
 * but uses Laravel's Cache system for web environments.
 */
class SecureStorageFaker
{
    /**
     * Cache key prefix for secure storage items
     */
    private const CACHE_PREFIX = 'secure_storage_';

    /**
     * Get a value from secure storage
     *
     * @param string $key
     * @return mixed
     */
    public static function get(string $key)
    {
        try {
            $cacheKey = self::getCacheKey($key);
            $value = Cache::get($cacheKey);
            
            // Log for debugging purposes in development
            if (config('app.debug', false)) {
                Log::debug('SecureStorageFaker::get', [
                    'key' => $key,
                    'cache_key' => $cacheKey,
                    'has_value' => !is_null($value)
                ]);
            }
            
            return $value;
        } catch (\Throwable $e) {
            Log::warning('SecureStorageFaker::get failed', [
                'key' => $key,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Set a value in secure storage
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public static function set(string $key, $value): void
    {
        try {
            $cacheKey = self::getCacheKey($key);
            
            // Store permanently in cache (similar to secure storage behavior)
            Cache::forever($cacheKey, $value);
            
            // Log for debugging purposes in development
            if (config('app.debug', false)) {
                Log::debug('SecureStorageFaker::set', [
                    'key' => $key,
                    'cache_key' => $cacheKey,
                    'value_type' => gettype($value)
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('SecureStorageFaker::set failed', [
                'key' => $key,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Delete a value from secure storage
     *
     * @param string $key
     * @return void
     */
    public static function delete(string $key): void
    {
        try {
            $cacheKey = self::getCacheKey($key);
            Cache::forget($cacheKey);
            
            // Log for debugging purposes in development
            if (config('app.debug', false)) {
                Log::debug('SecureStorageFaker::delete', [
                    'key' => $key,
                    'cache_key' => $cacheKey
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('SecureStorageFaker::delete failed', [
                'key' => $key,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Check if a key exists in secure storage
     *
     * @param string $key
     * @return bool
     */
    public static function has(string $key): bool
    {
        try {
            $cacheKey = self::getCacheKey($key);
            return Cache::has($cacheKey);
        } catch (\Throwable $e) {
            Log::warning('SecureStorageFaker::has failed', [
                'key' => $key,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Clear all secure storage data
     *
     * @return void
     */
    public static function clear(): void
    {
        try {
            // Get all cache keys with our prefix and delete them
            // Note: This is a simplified implementation. In production,
            // you might want to use a more efficient method based on your cache driver
            $pattern = self::CACHE_PREFIX . '*';
            
            // For file-based cache, we can use glob patterns
            if (config('cache.default') === 'file') {
                $cachePath = config('cache.stores.file.path', storage_path('framework/cache'));
                $files = glob($cachePath . '/data/' . $pattern);
                foreach ($files as $file) {
                    unlink($file);
                }
            }
            
            // Log for debugging purposes in development
            if (config('app.debug', false)) {
                Log::debug('SecureStorageFaker::clear', [
                    'cache_driver' => config('cache.default')
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('SecureStorageFaker::clear failed', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get all keys in secure storage
     *
     * @return array
     */
    public static function keys(): array
    {
        try {
            // This is a simplified implementation
            // In a real scenario, you might want to maintain a separate index
            // or use a cache driver that supports key enumeration
            $keys = [];
            
            // For file-based cache, we can scan the cache directory
            if (config('cache.default') === 'file') {
                $cachePath = config('cache.stores.file.path', storage_path('framework/cache'));
                $files = glob($cachePath . '/data/' . self::CACHE_PREFIX . '*');
                foreach ($files as $file) {
                    $filename = basename($file);
                    $key = str_replace(self::CACHE_PREFIX, '', $filename);
                    $keys[] = $key;
                }
            }
            
            return $keys;
        } catch (\Throwable $e) {
            Log::error('SecureStorageFaker::keys failed', [
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Generate cache key with prefix
     *
     * @param string $key
     * @return string
     */
    private static function getCacheKey(string $key): string
    {
        return self::CACHE_PREFIX . $key;
    }
}
