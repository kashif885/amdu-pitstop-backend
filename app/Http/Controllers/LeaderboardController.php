<?php

namespace App\Http\Controllers;

use App\Models\Leaderboard;
use App\Models\AuditLog;
use App\Services\WebSocketNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LeaderboardController extends Controller
{
    public function __construct(protected WebSocketNotifier $notifier) {}

    /**
     * GET /api/leaderboard
     * Returns overall leaderboard (sum of scores across all challenges).
     */
    public function index()
    {
        $data = Leaderboard::selectRaw('
                participant_id,
                SUM(score) as total_score,
                SUM(total_time) as total_time
            ')
            ->with('participant')
            ->groupBy('participant_id')
            ->orderByDesc('total_score')
            ->orderBy('total_time')
            ->limit(50)
            ->get()
            ->map(fn($l, $i) => [
                'rank'       => $i + 1,
                'name'       => $l->participant->full_name,
                'company'    => $l->participant->company,
                'score'      => $l->total_score,
                'total_time' => gmdate('H:i:s', (int) $l->total_time),
            ]);

        return response()->json($data);
    }

    /**
     * GET /api/leaderboard/{challengeId}
     * Returns leaderboard for a specific challenge.
     */
    public function byChallenge(int $challengeId)
    {
        $data = Leaderboard::where('challenge_id', $challengeId)
            ->with('participant')
            ->orderBy('rank')
            ->limit(50)
            ->get()
            ->map(fn($l) => [
                'rank'       => $l->rank,
                'name'       => $l->participant->full_name,
                'company'    => $l->participant->company,
                'score'      => $l->score,
                'total_time' => gmdate('H:i:s', (int) $l->total_time),
            ]);

        return response()->json($data);
    }

    /**
     * POST /api/admin/leaderboard/freeze
     * Freezes the leaderboard — no more updates broadcast.
     */
    public function freeze(Request $request)
    {
        Cache::put('leaderboard_frozen', true);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Leaderboard Frozen']);
        $this->notifier->broadcast('leaderboard_frozen', []);
        return response()->json(['message' => 'Leaderboard frozen']);
    }

    /**
     * POST /api/admin/leaderboard/unfreeze
     */
    public function unfreeze(Request $request)
    {
        Cache::forget('leaderboard_frozen');
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Leaderboard Unfrozen']);
        $this->notifier->broadcast('leaderboard_unfrozen', []);
        return response()->json(['message' => 'Leaderboard unfrozen']);
    }

    /**
     * POST /api/admin/leaderboard/reset
     * Deletes all leaderboard entries and broadcasts reset event.
     */
    public function reset(Request $request)
    {
        Leaderboard::truncate();
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Leaderboard Reset']);
        $this->notifier->broadcast('leaderboard_reset', []);
        return response()->json(['message' => 'Leaderboard reset']);
    }
}