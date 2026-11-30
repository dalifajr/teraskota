<?php

namespace App\Http\Middleware;

use App\Models\WebsiteVisit;
use App\Services\VisitorTrackingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackWebsiteVisitor
{
    protected static ?bool $tableExists = null;

    protected VisitorTrackingService $trackingService;

    public function __construct(VisitorTrackingService $trackingService)
    {
        $this->trackingService = $trackingService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $visit = null;
        $newVisitorCookie = null;

        if ($this->shouldTrack($request)) {
            try {
                if (static::$tableExists === null || app()->runningUnitTests()) {
                    static::$tableExists = Schema::hasTable('website_visits');
                }

                if (static::$tableExists) {
                    $visitorToken = (string) $request->cookie('kl_vid', '');
                    if (!preg_match('/^[a-zA-Z0-9\-]{16,64}$/', $visitorToken)) {
                        $visitorToken = (string) Str::uuid();
                        $newVisitorCookie = $visitorToken;
                    }

                    $user = Auth::user();
                    $ip = $this->trackingService->resolveClientIp($request);
                    $loc = $this->trackingService->resolveInstantLocation($request, $ip);
                    $uaInfo = $this->trackingService->parseUserAgent($request->userAgent());
                    $path = '/' . ltrim($request->path(), '/');
                    if ($path === '//') {
                        $path = '/';
                    }

                    $now = now();

                    $visit = WebsiteVisit::create([
                        'visitor_token' => $visitorToken,
                        'session_id' => $request->hasSession() ? substr((string) $request->session()->getId(), 0, 100) : null,
                        'user_id' => $user?->id,
                        'tenant_id' => $user?->tenant_id,
                        'username' => $user?->username,
                        'user_role' => $user ? (string) ($user->role ?: 'admin') : 'guest',
                        'ip_address' => $ip,
                        'country' => $loc['country'],
                        'region' => $loc['region'],
                        'city' => $loc['city'],
                        'location_label' => $loc['location_label'],
                        'page_path' => substr($path, 0, 255),
                        'page_title' => $this->trackingService->resolvePageTitle($path),
                        'full_url' => $this->trackingService->sanitizeUrl($request->fullUrl()),
                        'referrer' => $this->trackingService->normalizeReferrer($request->headers->get('referer'), $request->getHost()),
                        'device_type' => $uaInfo['device_type'],
                        'browser' => $uaInfo['browser'],
                        'user_agent' => substr((string) ($request->userAgent() ?? ''), 0, 255),
                        'is_bot' => $uaInfo['is_bot'],
                        'visited_at' => $now,
                        'last_seen_at' => $now,
                        'duration_seconds' => 0,
                    ]);

                    View::share('klActiveVisit', [
                        'id' => $visit->id,
                        'token' => $visit->generatePingToken(),
                        'ping_url' => url('/visitor/ping'),
                        'needs_geo' => (bool) ($loc['needs_lookup'] && !$uaInfo['is_bot']),
                    ]);

                    // Non-blocking GeoIP lookup AFTER response is flushed to the browser
                    if ($loc['needs_lookup'] && !$uaInfo['is_bot']) {
                        $visitId = $visit->id;
                        $service = $this->trackingService;
                        app()->terminating(function () use ($visitId, $ip, $service) {
                            try {
                                $resolved = $service->lookupPublicIpLocation($ip);
                                if ($resolved && !empty($resolved['city'])) {
                                    WebsiteVisit::where('id', $visitId)->orWhere(function ($q) use ($ip) {
                                        $q->where('ip_address', $ip)->whereNull('city');
                                    })->update([
                                        'country' => $resolved['country'],
                                        'region' => $resolved['region'],
                                        'city' => $resolved['city'],
                                        'location_label' => $resolved['location_label'],
                                    ]);
                                }
                            } catch (\Throwable $e) {
                                // Never affect user experience on background lookup error
                            }
                        });
                    }
                }
            } catch (\Throwable $e) {
                // Tracking failure must never interrupt normal application flow
            }
        }

        $response = $next($request);

        if ($newVisitorCookie !== null && method_exists($response, 'headers')) {
            $response->headers->setCookie(
                cookie('kl_vid', $newVisitorCookie, 60 * 24 * 30, '/', null, $request->isSecure(), true, false, 'Lax')
            );
        }

        return $response;
    }

    protected function shouldTrack(Request $request): bool
    {
        if (!$request->isMethod('GET')) {
            return false;
        }

        if ($request->ajax() || $request->expectsJson() || $request->wantsJson()) {
            return false;
        }

        // Ignore browser prefetch / speculative loads
        if (
            strtolower((string) $request->header('Purpose', '')) === 'prefetch'
            || strtolower((string) $request->header('Sec-Purpose', '')) === 'prefetch'
        ) {
            return false;
        }

        $path = ltrim($request->path(), '/');

        // Exclude noise endpoints, polling APIs, exports, webhooks, and the visitor monitor itself
        $excludedPrefixes = [
            'visitor/',
            'listener/',
            'superadmin/visitors',
            'superadmin/quick-search',
            'quick-search',
            'notifications/',
            'pos/bootstrap',
            'pos/summary-today',
            'pos/qris/',
            'pos/receipt/',
            'up',
            'auto-migrate',
            'storage/',
            'assets/',
            'icons/',
            'uploads/',
        ];

        foreach ($excludedPrefixes as $prefix) {
            if ($path === rtrim($prefix, '/') || str_starts_with($path, $prefix)) {
                return false;
            }
        }

        // Exclude CSV/PDF/template/status polling endpoints & static files
        if (preg_match('/(\/export|\/template|\/pdf|\/status|\.(css|js|png|jpg|jpeg|webp|svg|ico|woff2?|webmanifest|map|txt|xml))$/i', $path)) {
            return false;
        }

        return true;
    }
}
