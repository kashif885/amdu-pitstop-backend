<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class WebSocketNotifier
{
    protected string $broadcastUrl;

    public function __construct()
    {
        $this->broadcastUrl = env('WEBSOCKET_BROADCAST_URL', 'http://localhost:3001/broadcast');
    }

    /**
     * Broadcast an event to all connected WebSocket clients via the Node.js server.
     *
     * @param  string  $event   e.g. 'leaderboard_update', 'leaderboard_frozen'
     * @param  mixed   $data    Any JSON-serializable payload
     */
    public function broadcast(string $event, mixed $data): void
    {
        // If leaderboard is frozen, skip leaderboard_update broadcasts
        if ($event === 'leaderboard_update' && Cache::get('leaderboard_frozen')) {
            Log::info('[WebSocketNotifier] Leaderboard is frozen — skipping broadcast.');
            return;
        }

        try {
            $response = Http::timeout(3)->post($this->broadcastUrl, [
                'event' => $event,
                'data'  => $data,
            ]);

            if ($response->failed()) {
                Log::warning('[WebSocketNotifier] Broadcast failed', [
                    'event'  => $event,
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            // Non-fatal: don't crash the main request if WS server is down
            Log::error('[WebSocketNotifier] Could not reach WS server: ' . $e->getMessage());
        }
    }
}