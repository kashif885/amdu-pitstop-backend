<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Models\Challenge;
use App\Models\Question;
use App\Models\Attempt;
use App\Models\AuditLog;
use App\Models\Device;
use App\Services\QRCodeService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(protected QRCodeService $qrService) {}

    // ─── Dashboard ─────────────────────────────────────────────────────────

    public function dashboard()
    {
        return response()->json([
            'total_participants' => Participant::count(),
            'active_counters'    => Challenge::where('is_active', true)->count(),
            'total_submissions'  => Attempt::count(),
            'submissions_today'  => Attempt::whereDate('created_at', today())->count(),
            'live_devices'       => Device::where('status', 'active')->count(),
        ]);
    }

    // ─── Questions ─────────────────────────────────────────────────────────

    public function listQuestions()
    {
        $questions = Question::with('challenge')->latest()->paginate(20);
        return response()->json($questions);
    }

    public function createQuestion(Request $request)
    {
        $data = $request->validate([
            'challenge_id'   => 'required|exists:challenges,id',
            'text'           => 'required|string',
            'type'           => 'required|in:find_the_fault,know_your_tires,general',
            'image_url'      => 'nullable|url',
            'options'        => 'required|array|min:2',
            'correct_answer' => 'required|string',
            'time_limit'     => 'nullable|integer|min:10|max:300',
        ]);

        $question = Question::create($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Question Created: ' . $question->id]);

        return response()->json($question, 201);
    }

    public function updateQuestion(Request $request, int $id)
    {
        $question = Question::findOrFail($id);
        $data = $request->validate([
            'text'           => 'sometimes|string',
            'type'           => 'sometimes|in:find_the_fault,know_your_tires,general',
            'image_url'      => 'nullable|url',
            'options'        => 'sometimes|array|min:2',
            'correct_answer' => 'sometimes|string',
            'time_limit'     => 'nullable|integer|min:10|max:300',
        ]);
        $question->update($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Question Updated: ' . $id]);
        return response()->json($question);
    }

    public function deleteQuestion(Request $request, int $id)
    {
        Question::findOrFail($id)->delete();
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Question Deleted: ' . $id]);
        return response()->json(['message' => 'Question deleted']);
    }

    // ─── Challenges ─────────────────────────────────────────────────────────

    public function listChallenges()
    {
        return response()->json(Challenge::withCount('questions')->get());
    }

    public function createChallenge(Request $request)
    {
        $data = $request->validate([
            'title'     => 'required|string|max:255',
            'type'      => 'required|string',
            'is_active' => 'boolean',
        ]);

        // Generate unique QR code string
        $qrCode = 'CH-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $data['qr_code'] = $qrCode;

        // Generate and store QR image to S3
        $qrImageUrl = $this->qrService->generate($qrCode);
        $data['qr_image_url'] = $qrImageUrl;

        $challenge = Challenge::create($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Challenge Created: ' . $challenge->id]);

        return response()->json($challenge, 201);
    }

    public function deleteChallenge(Request $request, int $id)
    {
        Challenge::findOrFail($id)->delete();
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Challenge Deleted: ' . $id]);
        return response()->json(['message' => 'Challenge deleted']);
    }

    // ─── Devices ────────────────────────────────────────────────────────────

    public function listDevices()
    {
        return response()->json(Device::all());
    }

    public function updateDevice(Request $request, int $id)
    {
        $device = Device::findOrFail($id);
        $data = $request->validate(['status' => 'required|in:active,inactive']);
        $device->update($data);
        return response()->json($device);
    }

    // ─── Users / Roles ───────────────────────────────────────────────────────

    public function listUsers()
    {
        return response()->json(Participant::select('id', 'full_name', 'email', 'role', 'created_at')->get());
    }

    public function updateRole(Request $request, int $id)
    {
        $data = $request->validate(['role' => 'required|in:competitor,admin,vip']);
        $participant = Participant::findOrFail($id);
        $participant->update(['role' => $data['role']]);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => "Role Updated: user $id => {$data['role']}"]);
        return response()->json($participant);
    }

    // ─── Audit Logs ──────────────────────────────────────────────────────────

    public function auditLogs()
    {
        $logs = AuditLog::with('user:id,full_name')
            ->latest()
            ->paginate(50);
        return response()->json($logs);
    }
}