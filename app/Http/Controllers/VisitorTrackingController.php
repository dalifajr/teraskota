<?php

namespace App\Http\Controllers;

use App\Models\WebsiteVisit;
use App\Services\VisitorTrackingService;
use Illuminate\Http\Request;

class VisitorTrackingController extends Controller
{
    protected VisitorTrackingService $trackingService;

    public function __construct(VisitorTrackingService $trackingService)
    {
        $this->trackingService = $trackingService;
    }

    /**
     * Receive active duration, heartbeat, and optional client-side GeoIP fallback pings
     * from navigator.sendBeacon / fetch(keepalive).
     */
    public function ping(Request $request)
    {
        // navigator.sendBeacon may send raw JSON string with text/plain or application/json
        $payload = $request->all();
        if (empty($payload) && $request->getContent() !== '') {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $visitId = isset($payload['visit_id']) ? (int) $payload['visit_id'] : 0;
        $token = isset($payload['token']) ? (string) $payload['token'] : '';
        $duration = isset($payload['duration_seconds']) && is_numeric($payload['duration_seconds'])
            ? (int) round((float) $payload['duration_seconds'])
            : -1;

        if ($visitId <= 0 || $token === '' || $duration < 0) {
            return response()->json(['ok' => false, 'message' => 'Invalid payload.'], 422);
        }

        $visit = WebsiteVisit::find($visitId);
        if (!$visit || !$visit->verifyPingToken($token)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized ping token.'], 403);
        }

        // Cap maximum plausible single-page duration at 24 hours (86400s) and enforce monotonic increase
        $clampedDuration = min(86400, max((int) $visit->duration_seconds, $duration));

        $updateData = [
            'duration_seconds' => $clampedDuration,
            'last_seen_at' => now(),
        ];

        if (!empty($payload['page_title']) && is_string($payload['page_title'])) {
            $cleanTitle = trim(strip_tags($payload['page_title']));
            if ($cleanTitle !== '') {
                $updateData['page_title'] = substr($cleanTitle, 0, 160);
            }
        }

        // Layer 2 Fallback GeoIP (crucial when shared hosting blocks server-side outbound HTTP)
        if (empty($visit->city) && !empty($payload['city']) && is_string($payload['city'])) {
            $city = substr(trim(strip_tags($payload['city'])), 0, 100);
            $region = !empty($payload['region']) && is_string($payload['region'])
                ? substr(trim(strip_tags($payload['region'])), 0, 100)
                : $visit->region;
            $rawCountry = !empty($payload['country']) && is_string($payload['country'])
                ? trim(strip_tags($payload['country']))
                : $visit->country;
            $country = $this->trackingService->countryNameFromCode($rawCountry);

            if ($city !== '') {
                $label = $this->trackingService->formatLocationLabel($city, $region, $country);
                $geoFields = [
                    'city' => $city,
                    'region' => $region ?: null,
                    'country' => $country ? substr($country, 0, 80) : null,
                    'location_label' => $label,
                ];
                $updateData = array_merge($updateData, $geoFields);

                // Warm server-side cache & enrich older rows from same IP missing city
                if (!empty($visit->ip_address) && !$this->trackingService->isPrivateIp($visit->ip_address)) {
                    $this->trackingService->cacheIpLocation($visit->ip_address, $geoFields);
                    WebsiteVisit::where('ip_address', $visit->ip_address)
                        ->where('id', '!=', $visit->id)
                        ->whereNull('city')
                        ->update($geoFields);
                }
            }
        }

        $visit->update($updateData);

        return response()->json([
            'ok' => true,
            'duration_seconds' => $clampedDuration,
            'location_label' => $visit->location_label,
        ]);
    }
}
