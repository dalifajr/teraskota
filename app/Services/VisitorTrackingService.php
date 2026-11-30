<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class VisitorTrackingService
{
    protected const COUNTRY_NAMES = [
        'ID' => 'Indonesia',
        'SG' => 'Singapura',
        'MY' => 'Malaysia',
        'BN' => 'Brunei Darussalam',
        'TH' => 'Thailand',
        'VN' => 'Vietnam',
        'PH' => 'Filipina',
        'AU' => 'Australia',
        'JP' => 'Jepang',
        'KR' => 'Korea Selatan',
        'CN' => 'Tiongkok',
        'HK' => 'Hong Kong',
        'TW' => 'Taiwan',
        'IN' => 'India',
        'US' => 'Amerika Serikat',
        'GB' => 'Inggris',
        'NL' => 'Belanda',
        'DE' => 'Jerman',
        'FR' => 'Prancis',
        'CA' => 'Kanada',
        'AE' => 'Uni Emirat Arab',
        'SA' => 'Arab Saudi',
        'TL' => 'Timor Leste',
    ];

    /**
     * Resolve the true client IP address safely behind proxies / Cloudflare.
     */
    public function resolveClientIp(Request $request): string
    {
        $cfIp = trim((string) $request->header('CF-Connecting-IP', ''));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }

        $forwarded = trim((string) $request->header('X-Forwarded-For', ''));
        if ($forwarded !== '') {
            foreach (explode(',', $forwarded) as $candidate) {
                $candidate = trim($candidate);
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    return $candidate;
                }
            }
        }

        $ip = (string) ($request->ip() ?: '127.0.0.1');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }

    /**
     * Check whether an IP address is private / loopback / reserved.
     */
    public function isPrivateIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /**
     * Convert ISO 3166-1 alpha-2 country code (e.g. "ID") to readable country name ("Indonesia").
     */
    public function countryNameFromCode(?string $code): ?string
    {
        $clean = trim((string) ($code ?? ''));
        if ($clean === '') {
            return null;
        }

        $upper = strtoupper($clean);
        if (strlen($upper) === 2) {
            if (isset(self::COUNTRY_NAMES[$upper])) {
                return self::COUNTRY_NAMES[$upper];
            }
            if (class_exists(\Locale::class)) {
                $display = \Locale::getDisplayRegion('-' . $upper, 'id');
                if (is_string($display) && $display !== '' && strtoupper($display) !== $upper) {
                    return $display;
                }
            }
        }

        return $clean;
    }

    /**
     * Build a clean human-readable location label without duplicate parts.
     */
    public function formatLocationLabel(?string $city, ?string $region, ?string $country): string
    {
        $city = trim((string) ($city ?? ''));
        $region = trim((string) ($region ?? ''));
        $country = $this->countryNameFromCode($country) ?? '';

        $parts = [];
        foreach ([$city, $region, $country] as $part) {
            if ($part === '') {
                continue;
            }
            $already = false;
            foreach ($parts as $existing) {
                if (strcasecmp($existing, $part) === 0) {
                    $already = true;
                    break;
                }
            }
            if (!$already) {
                $parts[] = $part;
            }
        }

        return !empty($parts) ? substr(implode(', ', $parts), 0, 180) : 'Tidak Diketahui';
    }

    /**
     * Cache a resolved IP location for 7 days.
     */
    public function cacheIpLocation(string $ip, array $location): void
    {
        if ($this->isPrivateIp($ip) || empty($location['city'])) {
            return;
        }

        Cache::put("geoip:v2:{$ip}", [
            'country' => $location['country'] ?? null,
            'region' => $location['region'] ?? null,
            'city' => $location['city'] ?? null,
            'location_label' => $location['location_label'] ?? $this->formatLocationLabel(
                $location['city'] ?? null,
                $location['region'] ?? null,
                $location['country'] ?? null
            ),
        ], now()->addDays(7));
    }

    /**
     * Resolve location instantly (0 ms) using private-IP check, server cache, or CDN headers.
     * Always sets needs_lookup = true when city is still missing for a public IP!
     *
     * @return array{country: ?string, region: ?string, city: ?string, location_label: string, needs_lookup: bool}
     */
    public function resolveInstantLocation(Request $request, string $ip): array
    {
        if ($this->isPrivateIp($ip)) {
            return [
                'country' => 'Lokal',
                'region' => 'Intranet',
                'city' => 'Localhost',
                'location_label' => 'Lokal / Intranet',
                'needs_lookup' => false,
            ];
        }

        // Check server cache FIRST so previously resolved City+Region+Country wins over country-only Cloudflare headers
        $cached = Cache::get("geoip:v2:{$ip}");
        if (is_array($cached) && !empty($cached['city'])) {
            return array_merge($cached, ['needs_lookup' => false]);
        }

        // Cloudflare / CDN zero-latency geolocation headers
        $cfCountryRaw = trim((string) $request->header('CF-IPCountry', ''));
        $cfCity = trim((string) $request->header('CF-IPCity', ''));
        $cfRegion = trim((string) $request->header('CF-Region', ''));
        if ($cfCountryRaw !== '' && strtoupper($cfCountryRaw) !== 'XX') {
            $countryName = $this->countryNameFromCode($cfCountryRaw);
            $hasCity = ($cfCity !== '');

            return [
                'country' => $countryName,
                'region' => $cfRegion !== '' ? $cfRegion : null,
                'city' => $hasCity ? $cfCity : null,
                'location_label' => $this->formatLocationLabel($cfCity, $cfRegion, $countryName),
                // Cloudflare Free only sends CF-IPCountry without CF-IPCity -> keep needs_lookup = true!
                'needs_lookup' => !$hasCity,
            ];
        }

        return [
            'country' => null,
            'region' => null,
            'city' => null,
            'location_label' => 'Tidak Diketahui',
            'needs_lookup' => true,
        ];
    }

    /**
     * Perform cached, short-timeout multi-provider GeoIP lookup for a public IP.
     *
     * @return array{country: ?string, region: ?string, city: ?string, location_label: string}|null
     */
    public function lookupPublicIpLocation(string $ip, bool $forceRefresh = false): ?array
    {
        if ($this->isPrivateIp($ip) || app()->runningUnitTests()) {
            return null;
        }

        $cacheKey = "geoip:v2:{$ip}";
        if (!$forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && !empty($cached['city'])) {
                return $cached;
            }
            if (Cache::get("geoip:v2:fail:{$ip}")) {
                return null;
            }
        }

        // Provider 1: ipwho.is (HTTPS, free, fast)
        try {
            $res = Http::connectTimeout(1)->timeout(2)->acceptJson()->get('https://ipwho.is/' . urlencode($ip));
            if ($res->ok()) {
                $data = $res->json();
                if (is_array($data) && ($data['success'] ?? false) === true && !empty($data['city'])) {
                    return $this->storeAndReturnGeo($ip, $data['city'] ?? null, $data['region'] ?? null, $data['country_code'] ?? ($data['country'] ?? null));
                }
            }
        } catch (\Throwable $e) {
            // Fall through to Provider 2
        }

        // Provider 2: ip-api.com (HTTP, works even when OpenSSL/HTTPS CA is outdated on shared hosting)
        try {
            $res = Http::connectTimeout(1)->timeout(2)->acceptJson()->get('http://ip-api.com/json/' . urlencode($ip) . '?fields=status,countryCode,country,regionName,city');
            if ($res->ok()) {
                $data = $res->json();
                if (is_array($data) && ($data['status'] ?? '') === 'success' && !empty($data['city'])) {
                    return $this->storeAndReturnGeo($ip, $data['city'] ?? null, $data['regionName'] ?? null, $data['countryCode'] ?? ($data['country'] ?? null));
                }
            }
        } catch (\Throwable $e) {
            // Fall through to Provider 3
        }

        // Provider 3: get.geojs.io (HTTPS, free, reliable)
        try {
            $res = Http::connectTimeout(1)->timeout(2)->acceptJson()->get('https://get.geojs.io/v1/ip/geo/' . urlencode($ip) . '.json');
            if ($res->ok()) {
                $data = $res->json();
                if (is_array($data) && !empty($data['city'])) {
                    return $this->storeAndReturnGeo($ip, $data['city'] ?? null, $data['region'] ?? null, $data['country_code'] ?? ($data['country'] ?? null));
                }
            }
        } catch (\Throwable $e) {
            // Ignore outbound network failure on restricted shared hosting
        }

        // Short negative cache (15 mins) so failed outbound hosts don't stall every request
        Cache::put("geoip:v2:fail:{$ip}", true, now()->addMinutes(15));
        return null;
    }

    protected function storeAndReturnGeo(string $ip, ?string $city, ?string $region, ?string $country): array
    {
        $cleanCity = trim((string) ($city ?? ''));
        $cleanRegion = trim((string) ($region ?? ''));
        $cleanCountry = $this->countryNameFromCode($country);

        $resolved = [
            'country' => $cleanCountry ? substr($cleanCountry, 0, 80) : null,
            'region' => $cleanRegion !== '' ? substr($cleanRegion, 0, 100) : null,
            'city' => $cleanCity !== '' ? substr($cleanCity, 0, 100) : null,
            'location_label' => $this->formatLocationLabel($cleanCity, $cleanRegion, $cleanCountry),
        ];

        $this->cacheIpLocation($ip, $resolved);
        return $resolved;
    }

    /**
     * Lightweight User-Agent parser (no external dependencies).
     *
     * @return array{device_type: string, browser: string, is_bot: bool}
     */
    public function parseUserAgent(?string $userAgent): array
    {
        $ua = (string) ($userAgent ?? '');
        $lower = strtolower($ua);

        $isBot = $ua === ''
            || preg_match('/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|whatsapp|telegrambot|curl|wget|python-requests|httpclient|headless|lighthouse/i', $ua) === 1;

        if ($isBot) {
            $deviceType = 'bot';
        } elseif (preg_match('/ipad|tablet|playbook|silk/i', $ua) === 1) {
            $deviceType = 'tablet';
        } elseif (preg_match('/mobile|android|iphone|ipod|blackberry|iemobile|opera mini/i', $ua) === 1) {
            $deviceType = 'mobile';
        } else {
            $deviceType = 'desktop';
        }

        $browser = 'Lainnya';
        if ($isBot) {
            $browser = 'Bot / Crawler';
        } elseif (str_contains($lower, 'edg/') || str_contains($lower, 'edge/')) {
            $browser = 'Edge';
        } elseif (str_contains($lower, 'opr/') || str_contains($lower, 'opera')) {
            $browser = 'Opera';
        } elseif (str_contains($lower, 'samsungbrowser')) {
            $browser = 'Samsung Internet';
        } elseif (str_contains($lower, 'chrome') || str_contains($lower, 'crios')) {
            $browser = 'Chrome';
        } elseif (str_contains($lower, 'firefox') || str_contains($lower, 'fxios')) {
            $browser = 'Firefox';
        } elseif (str_contains($lower, 'safari')) {
            $browser = 'Safari';
        }

        return [
            'device_type' => $deviceType,
            'browser' => $browser,
            'is_bot' => $isBot,
        ];
    }

    /**
     * Map normalized path to a friendly Indonesian page label.
     */
    public function resolvePageTitle(string $path): string
    {
        $clean = '/' . ltrim($path, '/');

        return match (true) {
            $clean === '/' => 'Landing Page (Beranda)',
            $clean === '/login' => 'Halaman Login',
            $clean === '/register' => 'Pendaftaran Usaha Baru',
            $clean === '/dashboard' => 'Dashboard Admin Usaha',
            str_starts_with($clean, '/pos') => 'Terminal Kasir POS',
            str_starts_with($clean, '/transactions') => 'Riwayat Transaksi',
            str_starts_with($clean, '/menus') => 'Kelola Menu Produk',
            str_starts_with($clean, '/categories') => 'Kategori Menu',
            str_starts_with($clean, '/expenses') => 'Pengeluaran Kas',
            str_starts_with($clean, '/reports/daily-closing') => 'Tutup Kasir Harian (Z-Report)',
            str_starts_with($clean, '/reports') => 'Laporan Penjualan',
            str_starts_with($clean, '/billing') => 'Langganan & Paket',
            str_starts_with($clean, '/users') => 'Manajemen Pengguna',
            str_starts_with($clean, '/settings/store') => 'Profil & Branding Usaha',
            str_starts_with($clean, '/settings/profit') => 'Margin & Target Omzet',
            str_starts_with($clean, '/settings/qris') => 'Pengaturan QRIS & Webhook',
            str_starts_with($clean, '/profile') => 'Profil Akun',
            str_starts_with($clean, '/superadmin/tenants') => 'Super Admin · Daftar Usaha',
            str_starts_with($clean, '/superadmin/invoices') => 'Super Admin · Tagihan & Invoice',
            str_starts_with($clean, '/superadmin/plans') => 'Super Admin · Paket & Harga',
            str_starts_with($clean, '/superadmin/promos') => 'Super Admin · Kode Promo',
            str_starts_with($clean, '/superadmin/settings') => 'Super Admin · Pengaturan Platform',
            str_starts_with($clean, '/superadmin/audit-logs') => 'Super Admin · Audit Trail',
            str_starts_with($clean, '/superadmin/system-update') => 'Super Admin · Update Sistem',
            str_starts_with($clean, '/superadmin') => 'Super Admin · Dashboard SaaS',
            default => $clean,
        };
    }

    /**
     * Strip sensitive query parameters before persisting full URL.
     */
    public function sanitizeUrl(string $fullUrl): string
    {
        $parts = parse_url($fullUrl);
        if (!$parts) {
            return substr($fullUrl, 0, 500);
        }

        $base = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? '')
            . (isset($parts['port']) ? ':' . $parts['port'] : '')
            . ($parts['path'] ?? '/');

        if (!empty($parts['query'])) {
            parse_str($parts['query'], $params);
            foreach (['password', 'token', 'secret', 'key', '_token', 'signature'] as $sensitive) {
                unset($params[$sensitive]);
            }
            if (!empty($params)) {
                $base .= '?' . http_build_query($params);
            }
        }

        return substr($base, 0, 500);
    }

    /**
     * Normalize HTTP referrer to a clean display value.
     */
    public function normalizeReferrer(?string $referrer, ?string $currentHost): ?string
    {
        $ref = trim((string) ($referrer ?? ''));
        if ($ref === '') {
            return null;
        }

        $parsed = parse_url($ref);
        $host = strtolower((string) ($parsed['host'] ?? ''));
        if ($host === '' || ($currentHost && $host === strtolower($currentHost))) {
            return null; // Internal navigation within same site
        }

        return substr($host . ($parsed['path'] ?? ''), 0, 255);
    }
}
