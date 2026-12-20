<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Reads GA4 reports through the Google Analytics Data API (REST), authenticated as a service
 * account. No Google SDK needed: the OAuth token is obtained with a self-signed JWT (openssl).
 *
 * Config (config/services.php → ga4): GA4_PROPERTY_ID, GA4_CLIENT_EMAIL, GA4_PRIVATE_KEY.
 * The service account must be a Viewer on the GA4 property, and the "Google Analytics Data API"
 * must be enabled in its Google Cloud project.
 */
class GoogleAnalyticsService
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';
    private const REPORT_CACHE_SECONDS = 300; // GA4 Data API quotas are tight

    public function __construct(
        private ?string $propertyId = null,
        private ?string $clientEmail = null,
        private ?string $privateKey = null,
    ) {
        $this->propertyId ??= config('services.ga4.property_id');
        $this->clientEmail ??= config('services.ga4.client_email');
        $this->privateKey ??= config('services.ga4.private_key');
    }

    public function isConfigured(): bool
    {
        return filled($this->propertyId) && filled($this->clientEmail) && filled($this->privateKey);
    }

    /** Dashboard summary for the last 30 days (cached for 5 minutes). */
    public function dashboard(): array
    {
        return Cache::remember('ga4:dashboard:'.$this->propertyId, self::REPORT_CACHE_SECONDS, fn () => $this->fetchDashboard());
    }

    private function fetchDashboard(): array
    {
        $last30 = [['startDate' => '30daysAgo', 'endDate' => 'today']];

        // One batch call = one round trip for all five reports (batchRunReports allows up to 5).
        $reports = $this->batchRunReports([
            [
                'dateRanges' => $last30,
                'metrics' => $this->metrics(['activeUsers', 'screenPageViews', 'sessions', 'bounceRate', 'averageSessionDuration', 'purchaseRevenue', 'transactions']),
            ],
            [
                'dateRanges' => $last30,
                'dimensions' => [['name' => 'pagePath']],
                'metrics' => $this->metrics(['screenPageViews']),
                'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
                'limit' => 5,
            ],
            [
                'dateRanges' => [['startDate' => '6daysAgo', 'endDate' => 'today']],
                'dimensions' => [['name' => 'date']],
                'metrics' => $this->metrics(['activeUsers', 'screenPageViews']),
                'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
            ],
            [
                'dateRanges' => $last30,
                'dimensions' => [['name' => 'deviceCategory']],
                'metrics' => $this->metrics(['activeUsers']),
            ],
            [
                'dateRanges' => $last30,
                'dimensions' => [['name' => 'sessionDefaultChannelGroup']],
                'metrics' => $this->metrics(['sessions']),
            ],
        ]);

        [$total, $topPages, $weekly, $devices, $sources] = $reports;

        $t = $total['rows'][0]['metricValues'] ?? [];
        $val = fn (int $i) => $t[$i]['value'] ?? '0';
        $visitors = (int) $val(0);
        $pageViews = (int) $val(1);
        $sessions = (int) $val(2);

        $weeklyTraffic = ['categories' => [], 'visitors' => [], 'pageViews' => []];
        foreach ($weekly['rows'] ?? [] as $row) {
            $date = \DateTime::createFromFormat('Ymd', $row['dimensionValues'][0]['value'] ?? '', new \DateTimeZone('UTC'));
            $weeklyTraffic['categories'][] = $date ? $date->format('D') : '';
            $weeklyTraffic['visitors'][] = (int) ($row['metricValues'][0]['value'] ?? 0);
            $weeklyTraffic['pageViews'][] = (int) ($row['metricValues'][1]['value'] ?? 0);
        }

        return [
            'visitors' => $visitors,
            'pageViews' => $pageViews,
            'sessions' => $sessions,
            'bounceRate' => round((float) $val(3) * 100, 1),
            'avgSessionDuration' => $this->formatDuration((float) $val(4)),
            'revenue' => (float) $val(5),
            'transactions' => (int) $val(6),
            'topPages' => $this->rows($topPages, 'page', $pageViews, 'views'),
            'weeklyTraffic' => $weeklyTraffic,
            'deviceBreakdown' => $this->rows($devices, 'device', $visitors),
            'sourceBreakdown' => $this->rows($sources, 'source', $sessions),
        ];
    }

    private function batchRunReports(array $requests): array
    {
        $response = Http::withToken($this->accessToken())
            ->timeout(20)
            ->acceptJson()
            ->post("https://analyticsdata.googleapis.com/v1beta/properties/{$this->propertyId}:batchRunReports", [
                'requests' => $requests,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('GA4 Data API error ('.$response->status().'): '.($response->json('error.message') ?? $response->body()));
        }

        return $response->json('reports') ?? [];
    }

    /** OAuth access token for the service account, cached until shortly before it expires. */
    private function accessToken(): string
    {
        $cacheKey = 'ga4:token:'.md5((string) $this->clientEmail);
        if ($token = Cache::get($cacheKey)) {
            return $token;
        }

        $now = time();
        $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url(json_encode([
            'iss' => $this->clientEmail,
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        // .env values may carry literal "\n" sequences instead of real newlines.
        $pem = str_replace('\\n', "\n", trim((string) $this->privateKey, " \t\n\r\"'"));
        $key = openssl_pkey_get_private($pem);
        if (! $key || ! openssl_sign("$header.$claims", $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('GA4_PRIVATE_KEY is not a valid private key.');
        }
        $jwt = "$header.$claims.".$this->base64Url($signature);

        $response = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);
        if ($response->failed() || ! $response->json('access_token')) {
            throw new RuntimeException('Google token request failed: '.($response->json('error_description') ?? $response->body()));
        }

        $token = $response->json('access_token');
        Cache::put($cacheKey, $token, max(60, (int) $response->json('expires_in', 3600) - 300));

        return $token;
    }

    private function metrics(array $names): array
    {
        return array_map(fn ($name) => ['name' => $name], $names);
    }

    private function rows(array $report, string $label, int $whole, string $countKey = 'count'): array
    {
        return array_map(function ($row) use ($label, $whole, $countKey) {
            $count = (int) ($row['metricValues'][0]['value'] ?? 0);

            return [
                $label => $row['dimensionValues'][0]['value'] ?? '',
                $countKey => $count,
                'percentage' => $whole > 0 ? round($count / $whole * 100, 1) : 0,
            ];
        }, $report['rows'] ?? []);
    }

    private function formatDuration(float $seconds): string
    {
        $s = (int) floor($seconds);

        return intdiv($s, 60).':'.str_pad((string) ($s % 60), 2, '0', STR_PAD_LEFT);
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
