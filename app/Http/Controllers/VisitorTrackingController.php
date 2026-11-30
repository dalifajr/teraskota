<?php

namespace App\Http\Controllers;

use App\Models\WebsiteVisit;
use Illuminate\Http\Request;

class VisitorTrackingController extends Controller
{
    /**
     * Receive active duration & heartbeat pings from navigator.sendBeacon / fetch(keepalive).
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

        $visit->update($updateData);

        return response()->json([
            'ok' => true,
            'duration_seconds' => $clampedDuration,
        ]);
    }
}
