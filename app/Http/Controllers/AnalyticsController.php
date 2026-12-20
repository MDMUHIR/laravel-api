<?php

namespace App\Http\Controllers;

use App\Services\GoogleAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

/**
 * Admin dashboard analytics (GA4). Never returns made-up numbers: when GA4 is not configured or
 * Google fails, the response carries zeros plus status 'not_configured' | 'error'.
 */
class AnalyticsController extends Controller
{
    private const EMPTY = [
        'visitors' => 0,
        'pageViews' => 0,
        'sessions' => 0,
        'bounceRate' => 0,
        'avgSessionDuration' => '0:00',
        'revenue' => 0,
        'transactions' => 0,
        'topPages' => [],
        'weeklyTraffic' => ['categories' => [], 'visitors' => [], 'pageViews' => []],
        'deviceBreakdown' => [],
        'sourceBreakdown' => [],
    ];

    public function dashboard(GoogleAnalyticsService $ga): JsonResponse
    {
        $noStore = ['Cache-Control' => 'private, no-store'];

        if (! $ga->isConfigured()) {
            return response()->json(self::EMPTY + [
                'status' => 'not_configured',
                'message' => 'GA4 is not configured on the API server (GA4_PROPERTY_ID, GA4_CLIENT_EMAIL, GA4_PRIVATE_KEY).',
            ], 200, $noStore);
        }

        try {
            return response()->json($ga->dashboard() + ['status' => 'real_data'], 200, $noStore);
        } catch (\Throwable $e) {
            Log::error('GA4 analytics failed: '.$e->getMessage());

            return response()->json(self::EMPTY + [
                'status' => 'error',
                'message' => 'Could not read data from Google Analytics.',
                'error' => $e->getMessage(),
            ], 200, $noStore);
        }
    }
}
