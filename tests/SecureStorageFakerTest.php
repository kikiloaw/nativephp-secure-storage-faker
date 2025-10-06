<?php

namespace NativePHP\SecureStorageFaker\Tests;

use PHPUnit\Framework\TestCase;
use NativePHP\SecureStorageFaker\SecureStorageManager;
use NativePHP\SecureStorageFaker\SecureStorageFaker;

class SecureStorageFakerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Force faker mode for testing
        SecureStorageManager::forceFaker(true);
    }

    protected function tearDown(): void
    {
        // Reset after each test
        SecureStorageManager::reset();
        parent::tearDown();
    }

    public function test_can_set_and_get_value()
    {
        $key = 'test_key';
        $value = 'test_value';

        SecureStorageManager::set($key, $value);
        $result = SecureStorageManager::get($key);

        $this->assertEquals($value, $result);
    }

    public function test_can_check_if_key_exists()
    {
        $key = 'existing_key';
        $value = 'some_value';

        // Initially should not exist
        $this->assertFalse(SecureStorageManager::has($key));

        // Set a value
        SecureStorageManager::set($key, $value);

        // Now should exist
        $this->assertTrue(SecureStorageManager::has($key));
    }

    public function test_can_delete_value()
    {
        $key = 'deletable_key';
        $value = 'some_value';

        // Set a value
        SecureStorageManager::set($key, $value);
        $this->assertTrue(SecureStorageManager::has($key));

        // Delete the value
        SecureStorageManager::delete($key);

        // Should no longer exist
        $this->assertFalse(SecureStorageManager::has($key));
        $this->assertNull(SecureStorageManager::get($key));
    }

    public function test_can_store_different_data_types()
    {
        $testCases = [
            'string_key' => 'string_value',
            'int_key' => 123,
            'float_key' => 123.45,
            'bool_key' => true,
            'array_key' => ['key1' => 'value1', 'key2' => 'value2'],
            'null_key' => null,
        ];

        foreach ($testCases as $key => $value) {
            SecureStorageManager::set($key, $value);
            $result = SecureStorageManager::get($key);
            $this->assertEquals($value, $result, "Failed for key: {$key}");
        }
    }

    public function test_can_get_all_keys()
    {
        // Clear any existing keys
        SecureStorageManager::clear();

        // Set some test keys
        SecureStorageManager::set('key1', 'value1');
        SecureStorageManager::set('key2', 'value2');
        SecureStorageManager::set('key3', 'value3');

        $keys = SecureStorageManager::keys();

        $this->assertContains('key1', $keys);
        $this->assertContains('key2', $keys);
        $this->assertContains('key3', $keys);
        $this->assertCount(3, $keys);
    }

    public function test_can_clear_all_data()
    {
        // Set some test data
        SecureStorageManager::set('key1', 'value1');
        SecureStorageManager::set('key2', 'value2');

        $this->assertTrue(SecureStorageManager::has('key1'));
        $this->assertTrue(SecureStorageManager::has('key2'));

        // Clear all data
        SecureStorageManager::clear();

        // Should no longer exist
        $this->assertFalse(SecureStorageManager::has('key1'));
        $this->assertFalse(SecureStorageManager::has('key2'));
        $this->assertEmpty(SecureStorageManager::keys());
    }

    public function test_force_faker_mode()
    {
        // Force faker mode
        SecureStorageManager::forceFaker(true);
        
        // This should always use faker implementation
        SecureStorageManager::set('test', 'value');
        $this->assertEquals('value', SecureStorageManager::get('test'));

        // Reset and test again
        SecureStorageManager::reset();
        SecureStorageManager::set('test2', 'value2');
        $this->assertEquals('value2', SecureStorageManager::get('test2'));
    }
}
