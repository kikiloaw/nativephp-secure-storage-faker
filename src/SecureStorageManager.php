<?php

namespace NativePHP\SecureStorageFaker;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * SecureStorage Manager that automatically chooses between native and faker implementation
 * 
 * This class detects if the native NativePHP SecureStorage is available
 * and falls back to the faker implementation for web environments.
 */
class SecureStorageManager
{
    /**
     * Cache key prefix for secure storage items
     */
    private const CACHE_PREFIX = 'secure_storage_';

    /**
     * Index file name for tracking keys
     */
    private const INDEX_FILE = 'index.json';

    /**
     * Whether to use the native implementation
     */
    private static ?bool $useNative = null;

    /**
     * Get a value from secure storage
     *
     * @param string $key
     * @return mixed
     */
    public static function get(string $key)
    {
        if (self::shouldUseNative()) {
            return self::getNative($key);
        }
        
        return self::getFaker($key);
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
        if (self::shouldUseNative()) {
            self::setNative($key, $value);
        } else {
            self::setFaker($key, $value);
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
        if (self::shouldUseNative()) {
            self::deleteNative($key);
        } else {
            self::deleteFaker($key);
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
        if (self::shouldUseNative()) {
            return self::hasNative($key);
        }
        
        return self::hasFaker($key);
    }

    /**
     * Clear all secure storage data
     *
     * @return void
     */
    public static function clear(): void
    {
        if (self::shouldUseNative()) {
            self::clearNative();
        } else {
            self::clearFaker();
        }
    }

    /**
     * Get all keys in secure storage
     *
     * @return array
     */
    public static function keys(): array
    {
        if (self::shouldUseNative()) {
            return self::keysNative();
        }
        
        return self::keysFaker();
    }

    /**
     * Determine if we should use the native implementation
     *
     * @return bool
     */
    private static function shouldUseNative(): bool
    {
        if (self::$useNative !== null) {
            return self::$useNative;
        }

        // Check if we're in a native environment
        $isNative = self::isNativeEnvironment();
        
        // Also check if the native class exists and is working
        if ($isNative && class_exists('Native\Mobile\Facades\SecureStorage')) {
            try {
                // Test if the native SecureStorage is actually working
                $testKey = 'test_' . time();
                \Native\Mobile\Facades\SecureStorage::set($testKey, 'test');
                $result = \Native\Mobile\Facades\SecureStorage::get($testKey);
                \Native\Mobile\Facades\SecureStorage::delete($testKey);
                
                self::$useNative = ($result === 'test');
            } catch (\Throwable $e) {
                self::$useNative = false;
                if (self::shouldLog()) {
                    Log::warning('Native SecureStorage test failed, using faker', [
                        'error' => $e->getMessage()
                    ]);
                }
            }
        } else {
            self::$useNative = false;
        }

        if (self::shouldLog()) {
            Log::debug('SecureStorage environment detection', [
                'is_native_env' => $isNative,
                'native_class_exists' => class_exists('Native\Mobile\Facades\SecureStorage'),
                'using_native' => self::$useNative
            ]);
        }

        return self::$useNative;
    }

    /**
     * Check if we're running in a native environment
     *
     * @return bool
     */
    private static function isNativeEnvironment(): bool
    {
        // Check for NativePHP environment indicators
        $isConsole = false;
        try {
            if (function_exists('app')) {
                $app = app();
                if (method_exists($app, 'runningInConsole')) {
                    $isConsole = $app->runningInConsole();
                }
            }
        } catch (\Throwable $e) {
            // If we can't determine, assume not console
            $isConsole = false;
        }

        return (
            $isConsole === false && // Not running in console
            (
                defined('NATIVEPHP') && NATIVEPHP === true ||
                env('NATIVEPHP', false) === true ||
                isset($_SERVER['NATIVEPHP']) ||
                php_sapi_name() === 'nativephp' ||
                str_contains(php_sapi_name(), 'nativephp')
            )
        );
    }

    /**
     * Native implementation methods
     */
    private static function getNative(string $key)
    {
        return \Native\Mobile\Facades\SecureStorage::get($key);
    }

    private static function setNative(string $key, $value): void
    {
        \Native\Mobile\Facades\SecureStorage::set($key, $value);
    }

    private static function deleteNative(string $key): void
    {
        \Native\Mobile\Facades\SecureStorage::delete($key);
    }

    private static function hasNative(string $key): bool
    {
        try {
            $value = \Native\Mobile\Facades\SecureStorage::get($key);
            return $value !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function clearNative(): void
    {
        // Native implementation might not have a clear method
        // This is a placeholder - you might need to implement differently
        try {
            if (method_exists(\Native\Mobile\Facades\SecureStorage::class, 'clear')) {
                \Native\Mobile\Facades\SecureStorage::clear();
            }
        } catch (\Throwable $e) {
            if (self::shouldLog()) {
                Log::warning('Native SecureStorage clear not available', [
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    private static function keysNative(): array
    {
        // Native implementation might not have a keys method
        // This is a placeholder - you might need to implement differently
        try {
            if (method_exists(\Native\Mobile\Facades\SecureStorage::class, 'keys')) {
                return \Native\Mobile\Facades\SecureStorage::keys();
            }
        } catch (\Throwable $e) {
            if (self::shouldLog()) {
                Log::warning('Native SecureStorage keys not available', [
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return [];
    }

    /**
     * Faker implementation methods
     */
    private static function getFaker(string $key)
    {
        try {
            $cacheKey = self::getCacheKey($key);
            
            // When in faker mode, always use file cache for consistency
            $value = self::getFileCache($cacheKey);
            
            if (self::shouldLog()) {
                Log::debug('SecureStorageFaker::get', [
                    'key' => $key,
                    'cache_key' => $cacheKey,
                    'has_value' => !is_null($value)
                ]);
            }
            
            return $value;
        } catch (\Throwable $e) {
            if (self::shouldLog()) {
                Log::warning('SecureStorageFaker::get failed', [
                    'key' => $key,
                    'error' => $e->getMessage()
                ]);
            }
            return null;
        }
    }

    private static function setFaker(string $key, $value): void
    {
        try {
            $cacheKey = self::getCacheKey($key);
            
            // When in faker mode, always use file cache for consistency
            self::setFileCache($cacheKey, $value);
            
            // Update the index with the original key (not the cache key)
            self::updateFileCacheIndex($key, true);
            
            // Only log if we're in a Laravel context and debug is enabled
            if (self::shouldLog()) {
                Log::debug('SecureStorageFaker::set', [
                    'key' => $key,
                    'cache_key' => $cacheKey,
                    'value_type' => gettype($value)
                ]);
            }
        } catch (\Throwable $e) {
            if (self::shouldLog()) {
                Log::error('SecureStorageFaker::set failed', [
                    'key' => $key,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    private static function deleteFaker(string $key): void
    {
        try {
            $cacheKey = self::getCacheKey($key);
            
            // When in faker mode, always use file cache for consistency
            self::deleteFileCache($cacheKey);
            
            // Update the index with the original key (not the cache key)
            self::updateFileCacheIndex($key, false);
            
            if (self::shouldLog()) {
                Log::debug('SecureStorageFaker::delete', [
                    'key' => $key,
                    'cache_key' => $cacheKey
                ]);
            }
        } catch (\Throwable $e) {
            if (self::shouldLog()) {
                Log::error('SecureStorageFaker::delete failed', [
                    'key' => $key,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    private static function hasFaker(string $key): bool
    {
        try {
            $cacheKey = self::getCacheKey($key);
            
            // When in faker mode, always use file cache for consistency
            return self::hasFileCache($cacheKey);
        } catch (\Throwable $e) {
            if (self::shouldLog()) {
                Log::warning('SecureStorageFaker::has failed', [
                    'key' => $key,
                    'error' => $e->getMessage()
                ]);
            }
            return false;
        }
    }

    private static function clearFaker(): void
    {
        try {
            // Always use file cache for clear since we're in faker mode
            self::clearFileCache();
            
            if (self::shouldLog()) {
                Log::debug('SecureStorageFaker::clear', [
                    'cache_driver' => 'file',
                    'cleared_keys' => 'all'
                ]);
            }
        } catch (\Throwable $e) {
            if (self::shouldLog()) {
                Log::error('SecureStorageFaker::clear failed', [
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    private static function keysFaker(): array
    {
        try {
            // Always use file cache for keys since we're in faker mode
            return self::keysFileCache();
        } catch (\Throwable $e) {
            if (self::shouldLog()) {
                Log::error('SecureStorageFaker::keys failed', [
                    'error' => $e->getMessage()
                ]);
            }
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

    /**
     * Check if we should log (only in Laravel context with debug enabled)
     *
     * @return bool
     */
    private static function shouldLog(): bool
    {
        if (!function_exists('config') || !function_exists('app')) {
            return false;
        }

        try {
            return config('app.debug', false);
        } catch (\Throwable $e) {
            // If we can't access config, assume we shouldn't log
            return false;
        }
    }

    /**
     * Check if we're in a proper Laravel context
     *
     * @return bool
     */
    private static function isLaravelContext(): bool
    {
        if (!function_exists('app') || !function_exists('config')) {
            return false;
        }

        try {
            // Try to access the Laravel application container
            $app = app();
            if ($app === null) {
                return false;
            }

            // Also try to access config to make sure it's properly initialized
            config('app.debug', false);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Force the use of faker implementation (for testing)
     *
     * @param bool $force
     * @return void
     */
    public static function forceFaker(bool $force = true): void
    {
        self::$useNative = !$force;
    }

    /**
     * Reset the environment detection
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$useNative = null;
    }

    /**
     * Simple file-based cache methods for when Laravel is not available
     */
    private static function getFileCachePath(): string
    {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'secure_storage_faker' . DIRECTORY_SEPARATOR;
    }

    private static function setFileCache(string $key, $value): void
    {
        $path = self::getFileCachePath();
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
        
        $filePath = $path . md5($key);
        $result = file_put_contents($filePath, serialize($value));
        
        // Debug output
        if (self::shouldLog()) {
            Log::debug('setFileCache', [
                'key' => $key,
                'path' => $path,
                'file_path' => $filePath,
                'write_result' => $result,
                'file_exists' => file_exists($filePath)
            ]);
        }
    }

    private static function getFileCache(string $key)
    {
        $filePath = self::getFileCachePath() . md5($key);
        if (file_exists($filePath)) {
            return unserialize(file_get_contents($filePath));
        }
        return null;
    }

    private static function deleteFileCache(string $key): void
    {
        $filePath = self::getFileCachePath() . md5($key);
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    private static function hasFileCache(string $key): bool
    {
        $filePath = self::getFileCachePath() . md5($key);
        return file_exists($filePath);
    }

    private static function clearFileCache(): void
    {
        $path = self::getFileCachePath();
        if (is_dir($path)) {
            $files = glob($path . '*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        
        // Clear the index
        self::clearFileCacheIndex();
    }

    private static function keysFileCache(): array
    {
        return self::getFileCacheIndex();
    }

    /**
     * Get all keys from file cache by scanning the cache directory
     * This is a simplified implementation that works with our current setup
     */
    private static function getAllFileCacheKeys(): array
    {
        return self::getFileCacheIndex();
    }

    /**
     * Update the file cache index
     */
    private static function updateFileCacheIndex(string $key, bool $add): void
    {
        $indexPath = self::getFileCachePath() . self::INDEX_FILE;
        $keys = self::getFileCacheIndex();
        
        if ($add) {
            if (!in_array($key, $keys)) {
                $keys[] = $key;
            }
        } else {
            $keys = array_filter($keys, function($k) use ($key) {
                return $k !== $key;
            });
        }
        
        file_put_contents($indexPath, json_encode(array_values($keys)));
    }

    /**
     * Get the file cache index
     */
    private static function getFileCacheIndex(): array
    {
        $indexPath = self::getFileCachePath() . self::INDEX_FILE;
        if (file_exists($indexPath)) {
            $content = file_get_contents($indexPath);
            $keys = json_decode($content, true);
            return is_array($keys) ? $keys : [];
        }
        return [];
    }

    /**
     * Clear the file cache index
     */
    private static function clearFileCacheIndex(): void
    {
        $indexPath = self::getFileCachePath() . self::INDEX_FILE;
        if (file_exists($indexPath)) {
            unlink($indexPath);
        }
    }
}
