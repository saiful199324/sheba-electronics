<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FacebookCapi
{
    public function send(string $eventName, array $user, array $custom, array $meta = [])
    {
        $sha    = fn($v)=> hash('sha256', strtolower(trim((string)$v)));
        $digits = fn($v)=> preg_replace('/\D+/', '', (string)$v);

        $userData = array_filter([
            'em' => !empty($user['email']) ? [$sha($user['email'])] : null,
            'ph' => !empty($user['phone']) ? [$sha($digits($user['phone']))] : null,
            'fn' => !empty($user['fn'])    ? [$sha($user['fn'])] : null,
            'ln' => !empty($user['ln'])    ? [$sha($user['ln'])] : null,
            'client_ip_address' => $user['ip'] ?? null,
            'client_user_agent' => $user['ua'] ?? null,
        ]);

        $payload = [
            'data' => [[
                'event_name'       => $eventName,
                'event_time'       => $meta['event_time'] ?? time(),
                'event_id'         => $meta['event_id'] ?? Str::uuid()->toString(), // dedupe key
                'action_source'    => 'website',
                'event_source_url' => $meta['event_source_url'] ?? url()->current(),
                'user_data'        => $userData,
                'custom_data'      => $custom,  // value, currency, contents...
            ]],
            'access_token' => config('services.facebook.access_token'),
        ];

        if ($code = config('services.facebook.test_event_code')) {
            $payload['test_event_code'] = $code; // শুধু টেস্টে
        }

        $ver   = config('services.facebook.api_version', 'v19.0');
        $pixel = config('services.facebook.pixel_id');

        return Http::asJson()
            ->post("https://graph.facebook.com/{$ver}/{$pixel}/events", $payload)
            ->json();
    }
}
