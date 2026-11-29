<?php

namespace App\Http\Controllers\Guests;

use App\Http\Controllers\Controller;
use App\Services\VisitorTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisitorEventController extends Controller
{
    public function store(Request $request, VisitorTrackingService $tracking): JsonResponse
    {
        $data = $request->validate([
            'event_name' => ['required', 'in:signup_cta_clicked,registration_viewed,registration_started'],
        ]);

        $tracking->recordEventForRequest($request, $data['event_name']);

        return response()->json(['accepted' => true], 202);
    }
}
