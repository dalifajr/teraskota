<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class VisitorTrackingService
{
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
     * Resolve location instantly (0 ms) using private-IP check, CDN headers, or cache.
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

        // Cloudflare / CDN zero-latency geolocation headers
        $cfCountry = trim((string) $request->header('CF-IPCountry', ''));
        $cfCity = trim((string) $request->header('CF-IPCity', ''));
        $cfRegion = trim((string) $request->header('CF-Region', ''));
        if ($cfCountry !== '' && strtoupper($cfCountry) !== 'XX') {
            $parts = array_filter([$cfCity, $cfRegion, strtoupper($cfCountry)]);
            return [
                'country' => strtoupper($cfCountry),
                'region' => $cfRegion ?: null,
                'city' => $cfCity ?: null,
                'location_label' => implode(', ', $parts),
                'needs_lookup' => false,
            ];
        }

        $cached = Cache::get("geoip:v1:{$ip}");
        if (is_array($cached) && !empty($cached['location_label'])) {
            return array_merge($cached, ['needs_lookup' => false]);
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
     * Perform cached, short-timeout GeoIP lookup for a public IP (called in app()->terminating).
     *
     * @return array{country: ?string, region: ?string, city: ?string, location_label: string}|null
     */
    public function lookupPublicIpLocation(string $ip): ?array
    {
        if ($this->isPrivateIp($ip) || app()->runningUnitTests()) {
            return null;
        }

        $cacheKey = "geoip:v1:{$ip}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached['location_label'])) {
            return $cached;
        }

        try {
            $res = Http::connectTimeout(1)
                ->timeout(2)
                ->acceptJson()
                ->get('https://ipwho.is/' . urlencode($ip));

            if ($res->ok()) {
                $data = $res->json();
                if (is_array($data) && ($data['success'] ?? false) === true) {
                    $city = trim((string) ($data['city'] ?? ''));
                    $region = trim((string) ($data['region'] ?? ''));
                    $country = trim((string) ($data['country'] ?? ''));
                    $parts = array_values(array_unique(array_filter([$city, $region, $country])));

                    $resolved = [
                        'country' => $country !== '' ? substr($country, 0, 80) : null,
                        'region' => $region !== '' ? substr($region, 0, 100) : null,
                        'city' => $city !== '' ? substr($city, 0, 100) : null,
                        'location_label' => !empty($parts) ? substr(implode(', ', $parts), 0, 180) : 'Tidak Diketahui',
                    ];

                    Cache::put($cacheKey, $resolved, now()->addDays(7));
                    return $resolved;
                }
            }
        } catch (\Throwable $e) {
            // Silently ignore network/shared-hosting outbound blocks
        }

        // Negative-cache for 30 minutes to avoid repeated failed lookups
        Cache::put($cacheKey, [
            'country' => null,
            'region' => null,
            'city' => null,
            'location_label' => 'Tidak Diketahui',
        ], now()->addMinutes(30));

        return null;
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
