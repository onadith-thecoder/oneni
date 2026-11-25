<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Models\VerificationDocument;
use App\Support\Audit;
use App\Support\DocumentRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function requirements(Request $request): JsonResponse
    {
        return response()->json(DocumentRules::for($request->user()));
    }

    public function index(Request $request): JsonResponse
    {
        // file_path is never returned to anyone
        $documents = $request->user()->documents()
            ->latest('submitted_at')
            ->get(['id', 'doc_type', 'status', 'submitted_at']);

        return response()->json(['documents' => $documents]);
    }

    public function store(StoreDocumentRequest $request): JsonResponse
    {
        $user = $request->user();
        $type = $request->validated('doc_type');
        $file = $request->file('file');

        // Private disk, random name, extension taken from the real file content (not from the client)
        $path = $file->storeAs('verification-documents/'.$user->id, Str::uuid().'.'.$file->extension(), 'local');

        $previous = $user->documents()->where('doc_type', $type)->get();

        $document = new VerificationDocument(['doc_type' => $type, 'file_path' => $path]);
        $document->user_id = $user->id;
        $document->status = 'submitted';
        $document->save();

        // a new upload of the same type replaces the old one
        foreach ($previous as $old) {
            Storage::disk('local')->delete($old->file_path);
            $old->delete();
        }

        // a rejected user who uploads again goes back to the review queue
        if ($user->account_status === 'rejected') {
            $user->account_status = 'pending';
            $user->save();
            Audit::log('documents.resubmitted', $user, $user);
        }

        return response()->json([
            'document' => ['id' => $document->id, 'doc_type' => $document->doc_type, 'status' => 'submitted'],
        ], 201);
    }
}