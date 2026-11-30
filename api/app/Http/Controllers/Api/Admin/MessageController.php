<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomMessage;
use App\Support\Moderation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function destroy(Request $request, RoomMessage $message): JsonResponse
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:200', 'not_regex:/<[^>]*>/']]);

        Moderation::removeMessage($message, $request->user(), $request->input('reason'));

        return response()->json(['message' => 'The message was removed.']);
    }
}