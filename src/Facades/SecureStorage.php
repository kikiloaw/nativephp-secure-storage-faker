<?php

namespace NativePHP\SecureStorageFaker\Facades;

use Illuminate\Support\Facades\Facade;
use NativePHP\SecureStorageFaker\SecureStorageManager;

/**
 * SecureStorage Facade
 * 
 * This facade provides the same interface as the native NativePHP SecureStorage
 * but uses the faker implementation for web compatibility.
 */
class SecureStorage extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return SecureStorageManager::class;
    }

    /**
     * Get a value from secure storage
     *
     * @param string $key
     * @return mixed
     */
    public static function get(string $key)
    {
        return SecureStorageManager::get($key);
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
        SecureStorageManager::set($key, $value);
    }

    /**
     * Delete a value from secure storage
     *
     * @param string $key
     * @return void
     */
    public static function delete(string $key): void
    {
        SecureStorageManager::delete($key);
    }

    /**
     * Check if a key exists in secure storage
     *
     * @param string $key
     * @return bool
     */
    public static function has(string $key): bool
    {
        return SecureStorageManager::has($key);
    }

    /**
     * Clear all secure storage data
     *
     * @return void
     */
    public static function clear(): void
    {
        SecureStorageManager::clear();
    }

    /**
     * Get all keys in secure storage
     *
     * @return array
     */
    public static function keys(): array
    {
        return SecureStorageManager::keys();
    }
}
