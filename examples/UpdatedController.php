<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Native\Mobile\Facades\SecureStorage;

/**
 * Example of how to update your existing controllers to use the new
 * SecureStorage system without try-catch blocks
 */
class UpdatedController extends Controller
{
    /**
     * Get auth token from secure storage
     * 
     * This is a simplified version of your existing TokenStorageController
     * that no longer needs try-catch blocks since the faker handles fallbacks
     */
    public function getToken(): JsonResponse
    {
        // No more try-catch needed! The faker handles the fallback automatically
        $token = SecureStorage::get('auth_token');
        $session = SecureStorage::get('session_data');
        
        Log::info('Token retrieved', ['has_token' => !empty($token)]);
        
        return response()->json(['token' => $token, 'session' => $session]);
    }

    /**
     * Set auth token to secure storage
     */
    public function setToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'session' => ['nullable'],
        ]);

        // No more try-catch needed!
        SecureStorage::set('auth_token', $data['token']);
        if ($request->has('session')) {
            SecureStorage::set('session_data', $data['session']);
        }

        Log::info('Token saved successfully');
        return response()->json(['ok' => true]);
    }

    /**
     * Clear auth token from secure storage
     */
    public function clearToken(): JsonResponse
    {
        // No more try-catch needed!
        SecureStorage::delete('auth_token');
        SecureStorage::delete('session_data');

        Log::info('Token cleared successfully');
        return response()->json(['ok' => true]);
    }

    /**
     * Example of using additional methods
     */
    public function getStorageInfo(): JsonResponse
    {
        $keys = SecureStorage::keys();
        $hasToken = SecureStorage::has('auth_token');
        $hasSession = SecureStorage::has('session_data');

        return response()->json([
            'keys' => $keys,
            'has_token' => $hasToken,
            'has_session' => $hasSession,
            'total_keys' => count($keys)
        ]);
    }

    /**
     * Example of clearing all storage
     */
    public function clearAllStorage(): JsonResponse
    {
        SecureStorage::clear();
        
        Log::info('All secure storage cleared');
        return response()->json(['ok' => true, 'message' => 'All storage cleared']);
    }
}
