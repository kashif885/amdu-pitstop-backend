<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use Illuminate\Http\Request;

class ParticipantController extends Controller
{
    /**
     * List all participants (admin use).
     */
    public function index()
    {
        return response()->json(Participant::latest()->paginate(20));
    }

    /**
     * Get a single participant with their attempts.
     */
    public function show(int $id)
    {
        $participant = Participant::with(['attempts.challenge'])->findOrFail($id);
        return response()->json($participant);
    }

    /**
     * Update participant info.
     */
    public function update(Request $request, int $id)
    {
        $participant = Participant::findOrFail($id);
        $data = $request->validate([
            'full_name' => 'sometimes|string|max:255',
            'company'   => 'sometimes|string|max:255',
        ]);
        $participant->update($data);
        return response()->json($participant);
    }

    /**
     * Delete a participant.
     */
    public function destroy(int $id)
    {
        Participant::findOrFail($id)->delete();
        return response()->json(['message' => 'Participant deleted']);
    }
}