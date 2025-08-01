<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AttendanceRecordController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $memberId = $request->input('member_id');
        $sermonId = $request->input('sermon_id');

        if (!$memberId || !$sermonId) {
            return response()->json(['status' => 'error', 'message' => 'Missing required data.'], 400);
        }

        if (AttendanceRecord::hasAttended($memberId, $sermonId)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Member has already checked in.'
            ], 422);
        }

        // Create the record
        $newRecord = AttendanceRecord::create([
            'member_id' => $memberId,
            'sermon_id' => $sermonId,
        ]);

        // Update the last_attendance field in the Member model
        $newRecord->member->update(['last_attendance' => now()]);

        // Load the member's name for the response
        $newRecord->load('member');

        // Return a JSON success response with the new data
        return response()->json([
            'status' => 'success',
            'message' => 'Check-in successful!',
            'data' => [
                'member_name' => $newRecord->member->name ?? 'N/A',
                'checkin_time' => $newRecord->checkin_time->format('h:i:s A')
            ]
        ]);
    }
}
