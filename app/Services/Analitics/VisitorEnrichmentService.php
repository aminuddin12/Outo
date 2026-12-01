<?php

namespace App\Services\Analitics;

use App\Helpers\IpFingerprintHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Stevebauman\Location\Facades\Location;

use function donatj\UserAgent\parse_user_agent;

class VisitorEnrichmentService
{
    public function fromRequest(Request $request, array $telemetry = []): array
    {
        $userAgent = trim((string) ($telemetry['user_agent'] ?? $request->userAgent() ?? ''));
        $parsedUa = $this->parseUserAgent($userAgent);

        $locale = $this->resolveLanguage($request, $telemetry['locale'] ?? null);
        $timezone = $this->resolveTimezone($request, $telemetry['timezone'] ?? null);
        $geo = $this->resolveGeo($request, $timezone, $locale, $telemetry);

        $deviceType = isset($telemetry['device_type']) && is_string($telemetry['device_type'])
            ? $telemetry['device_type']
            : $parsedUa['device_type'];

        return [
            'user_agent' => $userAgent !== '' ? $userAgent : null,
            'device_type' => $deviceType,
            'browser' => $parsedUa['browser'],
            'os' => $parsedUa['os'],
            'language' => $locale,
            'timezone' => $timezone,
            'screen_resolution' => isset($telemetry['screen_resolution']) && is_string($telemetry['screen_resolution'])
                ? Str::limit($telemetry['screen_resolution'], 32, '')
                : null,
            'country_code' => $geo['country_code'],
            'continent' => $geo['continent'],
            'country_name' => $geo['country_name'],
            'region_name' => $geo['region_name'],
            'city' => $geo['city'],
            'district' => $geo['district'],
            'village' => $geo['village'],
            'latitude' => $geo['latitude'],
            'longitude' => $geo['longitude'],
            'accuracy_meters' => $geo['accuracy_meters'],
            'geo_source' => $geo['geo_source'],
            'geo_permission' => $geo['geo_permission'],
        ];
    }

    public function parseUserAgent(string $userAgent): array
    {
        if ($userAgent === '') {
            return [
                'device_type' => 'desktop',
                'browser' => 'Unknown',
                'os' => 'Unknown',
            ];
        }

        $parsed = parse_user_agent($userAgent);
        $platform = trim((string) ($parsed['platform'] ?? 'Unknown'));
        $browser = trim((string) ($parsed['browser'] ?? 'Unknown'));
        $version = trim((string) ($parsed['version'] ?? ''));

        $lower = Str::lower($userAgent);
        $deviceType = match (true) {
            str_contains($lower, 'bot') || str_contains($lower, 'crawl') || str_contains($lower, 'spider') => 'bot',
            str_contains($lower, 'ipad') || str_contains($lower, 'tablet') => 'tablet',
            str_contains($lower, 'mobile') || str_contains($lower, 'iphone') || (str_contains($lower, 'android') && ! str_contains($lower, 'tablet')) => 'mobile',
            default => 'desktop',
        };

        $browserLabel = $browser !== '' ? ($version !== '' ? $browser.' '.Str::before($version, '.') : $browser) : 'Unknown';

        return [
            'device_type' => $deviceType,
            'browser' => Str::limit($browserLabel, 64, ''),
            'os' => Str::limit($platform !== '' ? $platform : 'Unknown', 64, ''),
        ];
    }

    public function resolveGeo(Request $request, ?string $timezone, string $locale, array $telemetry = []): array
    {
        $permission = is_string($telemetry['geo_permission'] ?? null)
            ? $telemetry['geo_permission']
            : 'prompt';
        $accuracyMeters = isset($telemetry['accuracy_meters']) && is_numeric($telemetry['accuracy_meters'])
            ? max(0, (int) round((float) $telemetry['accuracy_meters']))
            : null;

        $lat = $telemetry['latitude'] ?? null;
        $lng = $telemetry['longitude'] ?? null;

        if (is_numeric($lat) && is_numeric($lng)) {
            $latFloat = (float) $lat;
            $lngFloat = (float) $lng;
            $reverseGeo = $this->reverseGeocodeCoordinates($latFloat, $lngFloat, $timezone, $locale);

            return [
                'continent' => $reverseGeo['continent'],
                'country_code' => $reverseGeo['country_code'],
                'country_name' => $reverseGeo['country_name'],
                'region_name' => $reverseGeo['region_name'],
                'city' => $reverseGeo['city'],
                'district' => $reverseGeo['district'],
                'village' => $reverseGeo['village'],
                'latitude' => $latFloat,
                'longitude' => $lngFloat,
                'accuracy_meters' => $accuracyMeters,
                'geo_source' => 'browser_gps',
                'geo_permission' => $permission === 'denied' ? 'denied' : 'granted',
            ];
        }

        $headerCountry = strtoupper(trim((string) (
            $request->header('CF-IPCountry')
            ?? $request->header('X-Country-Code')
            ?? $request->header('X-Vercel-IP-Country')
            ?? ''
        )));

        $headerCity = trim((string) (
            $request->header('CF-IPCity')
            ?? $request->header('X-Geo-City')
            ?? $request->header('X-Vercel-IP-City')
            ?? ''
        ));

        $headerRegion = trim((string) (
            $request->header('CF-Region')
            ?? $request->header('X-Geo-Region')
            ?? $request->header('X-Vercel-IP-Country-Region')
            ?? ''
        ));

        $headerLat = $request->header('CF-IPLatitude') ?? $request->header('X-Geo-Latitude');
        $headerLng = $request->header('CF-IPLongitude') ?? $request->header('X-Geo-Longitude');

        $countryCatalog = $this->countryCatalog();

        if ($headerCountry !== '' && $headerCountry !== 'XX' && isset($countryCatalog[$headerCountry])) {
            $base = $countryCatalog[$headerCountry];

            return [
                'continent' => $this->resolveContinent($headerCountry, $timezone),
                'country_code' => $headerCountry,
                'country_name' => $base['country_name'],
                'region_name' => $headerRegion !== '' ? $headerRegion : $base['region_name'],
                'city' => $headerCity !== '' ? $headerCity : $base['city'],
                'district' => '-',
                'village' => '-',
                'latitude' => is_numeric($headerLat) ? (float) $headerLat : $base['latitude'],
                'longitude' => is_numeric($headerLng) ? (float) $headerLng : $base['longitude'],
                'accuracy_meters' => null,
                'geo_source' => 'proxy_header',
                'geo_permission' => $permission,
            ];
        }

        $ipGeo = $this->resolvePublicIpLocation(IpFingerprintHelper::resolveIp($request));
        if ($ipGeo !== null) {
            return [
                ...$ipGeo,
                'continent' => $this->resolveContinent($ipGeo['country_code'] ?? null, $timezone),
                'district' => $ipGeo['district'] ?? '-',
                'village' => $ipGeo['village'] ?? '-',
                'accuracy_meters' => null,
                'geo_source' => 'ip_geo',
                'geo_permission' => $permission,
            ];
        }

        $fallback = $this->timezoneOrLocaleFallback($timezone, $locale);

        return [
            ...$fallback,
            'continent' => $this->resolveContinent($fallback['country_code'] ?? null, $timezone),
            'district' => '-',
            'village' => '-',
            'accuracy_meters' => null,
            'geo_source' => 'timezone_fallback',
            'geo_permission' => $permission,
        ];
    }

    private function reverseGeocodeCoordinates(float $lat, float $lng, ?string $timezone, string $locale): array
    {
        if (! app()->runningUnitTests()) {
            $cacheKey = sprintf('geo:nominatim:v2:%s:%s', round($lat, 3), round($lng, 3));

            $resolved = Cache::remember($cacheKey, now()->addHours(24), function () use ($lat, $lng, $timezone): ?array {
                try {
                    $response = Http::timeout(3)
                        ->withHeaders([
                            'User-Agent' => config('app.name', 'Outo').'/1.0 (analytics-geocoder)',
                            'Accept-Language' => 'en',
                        ])
                        ->get('https://nominatim.openstreetmap.org/reverse', [
                            'format' => 'jsonv2',
                            'lat' => $lat,
                            'lon' => $lng,
                            'zoom' => 16,
                            'addressdetails' => 1,
                        ]);

                    if (! $response->successful()) {
                        return null;
                    }

                    $data = $response->json();
                    $address = is_array($data['address'] ?? null) ? $data['address'] : [];
                    $countryCode = strtoupper((string) ($address['country_code'] ?? ''));

                    if ($countryCode === '') {
                        return null;
                    }

                    $city = (string) (
                        $address['city']
                        ?? $address['town']
                        ?? $address['municipality']
                        ?? $address['county']
                        ?? $address['state_district']
                        ?? $address['state']
                        ?? 'Unknown'
                    );

                    $district = (string) (
                        $address['city_district']
                        ?? $address['subdistrict']
                        ?? $address['suburb']
                        ?? $address['township']
                        ?? $address['district']
                        ?? '-'
                    );

                    $village = (string) (
                        $address['village']
                        ?? $address['hamlet']
                        ?? $address['neighbourhood']
                        ?? $address['quarter']
                        ?? $address['residential']
                        ?? '-'
                    );

                    $region = (string) ($address['state'] ?? $address['region'] ?? '-');
                    $countryName = (string) ($address['country'] ?? $countryCode);

                    return [
                        'continent' => $this->resolveContinent($countryCode, $timezone),
                        'country_code' => Str::limit($countryCode, 8, ''),
                        'country_name' => Str::limit($countryName, 100, ''),
                        'region_name' => Str::limit($region, 100, ''),
                        'city' => Str::limit($city, 100, ''),
                        'district' => Str::limit($district, 100, ''),
                        'village' => Str::limit($village, 100, ''),
                    ];
                } catch (\Throwable) {
                    return null;
                }
            });

            if (is_array($resolved)) {
                return $resolved;
            }
        }

        $fallback = $this->timezoneOrLocaleFallback($timezone, $locale);

        return [
            'continent' => $this->resolveContinent($fallback['country_code'] ?? null, $timezone),
            'country_code' => $fallback['country_code'],
            'country_name' => $fallback['country_name'],
            'region_name' => $fallback['region_name'],
            'city' => $fallback['city'],
            'district' => '-',
            'village' => '-',
        ];
    }

    private function resolvePublicIpLocation(string $ipAddress): ?array
    {
        if (app()->runningUnitTests()) {
            return null;
        }

        $isPublicIp = filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        if (! $isPublicIp) {
            return null;
        }

        return Cache::remember('geo:ip:'.md5($ipAddress), now()->addHour(), function () use ($ipAddress): ?array {
            try {
                $position = Location::get($ipAddress);
                if (! $position || ! is_string($position->countryCode) || $position->countryCode === '') {
                    return null;
                }

                $lat = is_numeric($position->latitude) ? (float) $position->latitude : null;
                $lng = is_numeric($position->longitude) ? (float) $position->longitude : null;

                if ($lat === null || $lng === null) {
                    return null;
                }

                return [
                    'country_code' => strtoupper(Str::limit($position->countryCode, 8, '')),
                    'country_name' => Str::limit((string) ($position->countryName ?: $position->countryCode), 100, ''),
                    'region_name' => Str::limit((string) ($position->regionName ?: '-'), 100, ''),
                    'city' => Str::limit((string) ($position->cityName ?: 'Unknown'), 100, ''),
                    'latitude' => $lat,
                    'longitude' => $lng,
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    private function timezoneOrLocaleFallback(?string $timezone, string $locale): array
    {
        $countryCatalog = $this->countryCatalog();

        if ($timezone !== null) {
            $tzMap = $this->timezoneCatalog();
            if (isset($tzMap[$timezone])) {
                $code = $tzMap[$timezone];
                $base = $countryCatalog[$code];

                return [
                    'country_code' => $code,
                    'country_name' => $base['country_name'],
                    'region_name' => $base['region_name'],
                    'city' => $this->timezoneCity($timezone) ?? $base['city'],
                    'latitude' => $base['latitude'],
                    'longitude' => $base['longitude'],
                ];
            }
        }

        $localeCountry = $this->localeDefaultCountry($locale);
        $base = $countryCatalog[$localeCountry] ?? $countryCatalog['ID'];

        return [
            'country_code' => $localeCountry,
            'country_name' => $base['country_name'],
            'region_name' => $base['region_name'],
            'city' => $base['city'],
            'latitude' => $base['latitude'],
            'longitude' => $base['longitude'],
        ];
    }

    private function resolveLanguage(Request $request, mixed $overrideLocale): string
    {
        if (is_string($overrideLocale) && trim($overrideLocale) !== '') {
            return Str::lower(Str::limit(trim($overrideLocale), 16, ''));
        }

        $accept = (string) $request->header('Accept-Language', '');
        if ($accept !== '') {
            $primary = Str::before(Str::before($accept, ','), ';');
            $lang = Str::lower(Str::before(trim($primary), '-'));
            if ($lang !== '') {
                return Str::limit($lang, 16, '');
            }
        }

        return Str::lower((string) app()->getLocale() ?: 'en');
    }

    private function resolveTimezone(Request $request, mixed $overrideTimezone): ?string
    {
        if (is_string($overrideTimezone) && trim($overrideTimezone) !== '') {
            return Str::limit(trim($overrideTimezone), 64, '');
        }

        $headerTz = trim((string) ($request->header('X-Timezone') ?? $request->header('CF-Timezone') ?? ''));

        return $headerTz !== '' ? Str::limit($headerTz, 64, '') : null;
    }

    private function localeDefaultCountry(string $locale): string
    {
        return match (Str::lower(Str::before($locale, '_'))) {
            'id' => 'ID',
            'ja' => 'JP',
            'fr' => 'FR',
            'de' => 'DE',
            'sg' => 'SG',
            default => 'US',
        };
    }

    private function timezoneCity(string $timezone): ?string
    {
        if (! str_contains($timezone, '/')) {
            return null;
        }

        return str_replace('_', ' ', Str::afterLast($timezone, '/'));
    }

    private function timezoneCatalog(): array
    {
        return [
            'Asia/Jakarta' => 'ID',
            'Asia/Makassar' => 'ID',
            'Asia/Jayapura' => 'ID',
            'Asia/Singapore' => 'SG',
            'Asia/Tokyo' => 'JP',
            'Asia/Seoul' => 'KR',
            'Asia/Bangkok' => 'TH',
            'Asia/Kuala_Lumpur' => 'MY',
            'Asia/Manila' => 'PH',
            'Asia/Kolkata' => 'IN',
            'Asia/Dubai' => 'AE',
            'Australia/Sydney' => 'AU',
            'Australia/Melbourne' => 'AU',
            'Europe/London' => 'GB',
            'Europe/Paris' => 'FR',
            'Europe/Berlin' => 'DE',
            'Europe/Amsterdam' => 'NL',
            'America/New_York' => 'US',
            'America/Chicago' => 'US',
            'America/Los_Angeles' => 'US',
            'America/Toronto' => 'CA',
            'America/Sao_Paulo' => 'BR',
        ];
    }

    public function resolveContinent(?string $countryCode, ?string $timezone = null): string
    {
        $code = strtoupper(trim((string) $countryCode));

        $map = [
            'ID' => 'Asia', 'SG' => 'Asia', 'MY' => 'Asia', 'TH' => 'Asia', 'PH' => 'Asia',
            'VN' => 'Asia', 'JP' => 'Asia', 'KR' => 'Asia', 'CN' => 'Asia', 'TW' => 'Asia',
            'HK' => 'Asia', 'IN' => 'Asia', 'PK' => 'Asia', 'BD' => 'Asia', 'AE' => 'Asia',
            'SA' => 'Asia', 'QA' => 'Asia', 'TR' => 'Asia', 'IL' => 'Asia',
            'GB' => 'Europe', 'FR' => 'Europe', 'DE' => 'Europe', 'NL' => 'Europe', 'ES' => 'Europe',
            'IT' => 'Europe', 'PT' => 'Europe', 'CH' => 'Europe', 'SE' => 'Europe', 'NO' => 'Europe',
            'PL' => 'Europe', 'RU' => 'Europe', 'UA' => 'Europe', 'IE' => 'Europe',
            'US' => 'North America', 'CA' => 'North America', 'MX' => 'North America',
            'BR' => 'South America', 'AR' => 'South America', 'CL' => 'South America', 'CO' => 'South America',
            'AU' => 'Oceania', 'NZ' => 'Oceania',
            'ZA' => 'Africa', 'EG' => 'Africa', 'NG' => 'Africa', 'KE' => 'Africa', 'MA' => 'Africa',
        ];

        if ($code !== '' && isset($map[$code])) {
            return $map[$code];
        }

        if (is_string($timezone) && str_contains($timezone, '/')) {
            $prefix = Str::before($timezone, '/');

            return match ($prefix) {
                'Asia' => 'Asia',
                'Europe' => 'Europe',
                'Australia', 'Pacific' => 'Oceania',
                'Africa' => 'Africa',
                'America' => 'North America',
                'Antarctica' => 'Antarctica',
                default => 'Asia',
            };
        }

        return 'Asia';
    }

    private function countryCatalog(): array
    {
        return [
            'ID' => ['country_name' => 'Indonesia', 'region_name' => 'Jakarta', 'city' => 'Jakarta', 'latitude' => -6.2088, 'longitude' => 106.8456],
            'SG' => ['country_name' => 'Singapore', 'region_name' => 'Central', 'city' => 'Singapore', 'latitude' => 1.3521, 'longitude' => 103.8198],
            'MY' => ['country_name' => 'Malaysia', 'region_name' => 'Kuala Lumpur', 'city' => 'Kuala Lumpur', 'latitude' => 3.1390, 'longitude' => 101.6869],
            'TH' => ['country_name' => 'Thailand', 'region_name' => 'Bangkok', 'city' => 'Bangkok', 'latitude' => 13.7563, 'longitude' => 100.5018],
            'PH' => ['country_name' => 'Philippines', 'region_name' => 'Metro Manila', 'city' => 'Manila', 'latitude' => 14.5995, 'longitude' => 120.9842],
            'JP' => ['country_name' => 'Japan', 'region_name' => 'Tokyo', 'city' => 'Tokyo', 'latitude' => 35.6762, 'longitude' => 139.6503],
            'KR' => ['country_name' => 'South Korea', 'region_name' => 'Seoul', 'city' => 'Seoul', 'latitude' => 37.5665, 'longitude' => 126.9780],
            'IN' => ['country_name' => 'India', 'region_name' => 'Maharashtra', 'city' => 'Mumbai', 'latitude' => 19.0760, 'longitude' => 72.8777],
            'AE' => ['country_name' => 'United Arab Emirates', 'region_name' => 'Dubai', 'city' => 'Dubai', 'latitude' => 25.2048, 'longitude' => 55.2708],
            'AU' => ['country_name' => 'Australia', 'region_name' => 'New South Wales', 'city' => 'Sydney', 'latitude' => -33.8688, 'longitude' => 151.2093],
            'GB' => ['country_name' => 'United Kingdom', 'region_name' => 'England', 'city' => 'London', 'latitude' => 51.5074, 'longitude' => -0.1278],
            'FR' => ['country_name' => 'France', 'region_name' => 'Ile-de-France', 'city' => 'Paris', 'latitude' => 48.8566, 'longitude' => 2.3522],
            'DE' => ['country_name' => 'Germany', 'region_name' => 'Berlin', 'city' => 'Berlin', 'latitude' => 52.5200, 'longitude' => 13.4050],
            'NL' => ['country_name' => 'Netherlands', 'region_name' => 'North Holland', 'city' => 'Amsterdam', 'latitude' => 52.3676, 'longitude' => 4.9041],
            'US' => ['country_name' => 'United States', 'region_name' => 'New York', 'city' => 'New York', 'latitude' => 40.7128, 'longitude' => -74.0060],
            'CA' => ['country_name' => 'Canada', 'region_name' => 'Ontario', 'city' => 'Toronto', 'latitude' => 43.6532, 'longitude' => -79.3832],
            'BR' => ['country_name' => 'Brazil', 'region_name' => 'Sao Paulo', 'city' => 'Sao Paulo', 'latitude' => -23.5505, 'longitude' => -46.6333],
        ];
    }
}
