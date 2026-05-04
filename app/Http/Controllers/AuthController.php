<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * POST /api/register
     *
     * badge_number  → printed on physical badge   e.g. BADGE-A1B2C3
     * qr_code       → participant personal QR      e.g. QR-X9Y8Z7   (DIFFERENT suffix)
     *
     * Challenge QR codes (CH-XXXXXX) are completely separate — created by admin only.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'company'   => 'required|string|max:255',
            'role'      => 'required|in:competitor,admin,vip',
            'email'     => 'required|email|unique:participants,email',
            'password'  => 'required|string|min:6',
        ]);

        // Generate TWO completely independent random suffixes
        // Each uses a fresh uniqid() call with different seeds
        $badgeSuffix = strtoupper(substr(md5(uniqid('badge_', true)), 0, 6));
        // Small sleep to ensure different microtime seed
        usleep(1000);
        $qrSuffix    = strtoupper(substr(md5(uniqid('qr_', true)), 8, 6));

        // Guarantee they are different (extremely rare edge case)
        while ($qrSuffix === $badgeSuffix) {
            $qrSuffix = strtoupper(substr(md5(uniqid('qr_retry_', true)), 4, 6));
        }

        $badgeNumber = 'BADGE-' . $badgeSuffix;  // e.g. BADGE-A1B2C3
        $qrCode      = 'QR-'    . $qrSuffix;     // e.g. QR-X9Y8Z7

        // Ensure uniqueness in DB (very rare collision)
        while (Participant::where('badge_number', $badgeNumber)->exists()) {
            $badgeNumber = 'BADGE-' . strtoupper(substr(md5(uniqid('b2_', true)), 0, 6));
        }
        while (Participant::where('qr_code', $qrCode)->exists()) {
            $qrCode = 'QR-' . strtoupper(substr(md5(uniqid('q2_', true)), 8, 6));
        }

        $participant = Participant::create([
            'full_name'    => $data['full_name'],
            'company'      => $data['company'],
            'role'         => $data['role'],
            'email'        => $data['email'],
            'password'     => Hash::make($data['password']),
            'badge_number' => $badgeNumber,
            'qr_code'      => $qrCode,
        ]);

        $token = $participant->createToken('auth_token')->plainTextToken;

        AuditLog::create([
            'user_id' => $participant->id,
            'action'  => 'Participant Registered: ' . $participant->full_name,
        ]);

        return response()->json([
            'participant' => $participant,
            'token'       => $token,
        ], 201);
    }

    /**
     * POST /api/login
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $participant = Participant::where('email', $data['email'])->first();

        if (!$participant || !Hash::check($data['password'], $participant->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $participant->createToken('auth_token')->plainTextToken;

        AuditLog::create([
            'user_id' => $participant->id,
            'action'  => 'Participant Login: ' . $participant->full_name,
        ]);

        return response()->json([
            'participant' => $participant,
            'token'       => $token,
        ]);
    }

    /**
     * GET /api/me
     */
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    /**
     * POST /api/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }
}