<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Models\Attempt;
use App\Models\Leaderboard;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    /**
     * GET /api/admin/exports/participants
     * Download participants as CSV.
     */
    public function participants(Request $request)
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Export Generated: Participants']);

        $rows = Participant::select('id', 'full_name', 'company', 'badge_number', 'role', 'email', 'created_at')
            ->get();

        return $this->csvResponse('participants.csv', ['ID', 'Full Name', 'Company', 'Badge', 'Role', 'Email', 'Registered At'], $rows->toArray());
    }

    /**
     * GET /api/admin/exports/results
     * Download all attempt results as CSV.
     */
    public function results(Request $request)
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Export Generated: Results']);

        $rows = Attempt::with(['participant:id,full_name,company', 'challenge:id,title'])
            ->get()
            ->map(fn($a) => [
                $a->id,
                $a->participant->full_name,
                $a->participant->company,
                $a->challenge->title,
                $a->score,
                $a->time_taken,
                $a->created_at,
            ]);

        return $this->csvResponse('results.csv', ['ID', 'Name', 'Company', 'Challenge', 'Score', 'Time (sec)', 'Submitted At'], $rows->toArray());
    }

    /**
     * GET /api/admin/exports/leaderboard
     * Download overall leaderboard as CSV.
     */
    public function leaderboard(Request $request)
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Export Generated: Leaderboard']);

        $rows = Leaderboard::with('participant')
            ->orderBy('rank')
            ->get()
            ->map(fn($l) => [
                $l->rank,
                $l->participant->full_name,
                $l->participant->company,
                $l->score,
                gmdate('H:i:s', (int) $l->total_time),
            ]);

        return $this->csvResponse('leaderboard.csv', ['Rank', 'Name', 'Company', 'Score', 'Total Time'], $rows->toArray());
    }

    // ─── Helper ────────────────────────────────────────────────────────────

    private function csvResponse(string $filename, array $headers, array $rows): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_values((array) $row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}