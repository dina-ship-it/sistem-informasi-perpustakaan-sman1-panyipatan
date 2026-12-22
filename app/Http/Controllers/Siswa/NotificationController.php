<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Services\SiswaNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function readAll(Request $request, SiswaNotificationService $service): JsonResponse
    {
        $service->markAllRead($request->user());

        return response()->json(['ok' => true, 'unread' => 0]);
    }
}