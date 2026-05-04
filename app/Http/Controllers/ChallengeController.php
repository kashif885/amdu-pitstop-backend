<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Attempt;
use App\Models\Leaderboard;
use App\Services\ScoringService;
use App\Services\WebSocketNotifier;
use Illuminate\Http\Request;

class ChallengeController extends Controller
{
    public function __construct(
        protected ScoringService     $scorer,
        protected WebSocketNotifier  $notifier,
    ) {}

    /**
     * GET /api/challenges/{qrCode}
     * Kiosk scans challenge QR and fetches challenge details.
     * Challenge lookup uses `qr_code` column.
     */
    public function getByQr(string $qrCode)
    {
        // Find by qr_code field (NOT code)
        $challenge = Challenge::where('qr_code', $qrCode)
            ->with('questions')
            ->firstOrFail();

        // Hide correct answers before sending to client
        $challenge->questions->each(fn($q) => $q->makeHidden('correct_answer'));

        return response()->json($challenge);
    }

    /**
     * GET /api/challenges/{id}/questions
     * Admin-only preview of full question list.
     */
    public function questions(int $id)
    {
        $challenge = Challenge::with('questions')->findOrFail($id);
        return response()->json($challenge->questions);
    }

    /**
     * POST /api/attempts
     * Submit challenge attempt (answers + time taken)
     */
    public function submitAttempt(Request $request)
    {
        $data = $request->validate([
            'challenge_id' => 'required|exists:challenges,id',
            'answers'      => 'required|array',
            'time_taken'   => 'required|numeric|min:0',
        ]);

        $participant = $request->user();

        $challenge = Challenge::with('questions')->findOrFail($data['challenge_id']);

        // Prevent duplicate attempt
        $existing = Attempt::where('participant_id', $participant->id)
            ->where('challenge_id', $data['challenge_id'])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'You have already attempted this challenge.',
                'attempt' => $existing,
            ], 409);
        }

        // Score calculation
        $score = $this->scorer->calculate($challenge->questions, $data['answers']);

        // Save attempt
        $attempt = Attempt::create([
            'participant_id' => $participant->id,
            'challenge_id'   => $data['challenge_id'],
            'answers'        => $data['answers'],
            'score'          => $score,
            'time_taken'     => $data['time_taken'],
        ]);

        // Leaderboard update
        $leaderboard = Leaderboard::updateOrCreate(
            ['participant_id' => $participant->id, 'challenge_id' => $data['challenge_id']],
            ['score' => $score, 'total_time' => $data['time_taken']]
        );

        // Recalculate ranks for this challenge
        $this->recalculateRanks($data['challenge_id']);

        // Fetch updated board data
        $leaderboardData = $this->getLeaderboardData($data['challenge_id']);

        // Broadcast via WebSocket
        $this->notifier->broadcast('leaderboard_update', $leaderboardData);

        return response()->json([
            'score'      => $score,
            'time_taken' => $data['time_taken'],
            'attempt'    => $attempt,
            'rank'       => $leaderboard->fresh()->rank,
        ]);
    }

    // ────────────────────────────────────────────────
    // Private Helpers
    // ────────────────────────────────────────────────

    private function recalculateRanks(int $challengeId): void
    {
        $entries = Leaderboard::where('challenge_id', $challengeId)
            ->orderByDesc('score')
            ->orderBy('total_time')
            ->get();

        foreach ($entries as $i => $entry) {
            $entry->update(['rank' => $i + 1]);
        }
    }

    private function getLeaderboardData(int $challengeId): array
    {
        return Leaderboard::where('challenge_id', $challengeId)
            ->with('participant')
            ->orderBy('rank')
            ->limit(20)
            ->get()
            ->map(fn($l) => [
                'rank'       => $l->rank,
                'name'       => $l->participant->full_name,
                'company'    => $l->participant->company,
                'score'      => $l->score,
                'total_time' => gmdate('H:i:s', (int) $l->total_time),
            ])
            ->toArray();
    }
}