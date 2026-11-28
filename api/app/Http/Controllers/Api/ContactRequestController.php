<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequestRequest;
use App\Http\Resources\ContactRequestResource;
use App\Models\ContactRequest;
use App\Models\Post;
use App\Notifications\ContactAnswered;
use App\Notifications\ContactApproved;
use App\Notifications\ContactRequested;
use App\Notifications\PostRecognised;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ContactRequestController extends Controller
{
    private const WITH = ['repost.post.currentVersion', 'requester', 'supervisor'];

    /** Supervisors see requests sent to them. Experts see the requests they sent. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', 'in:pending,accepted,declined']]);
        $user = $request->user();

        $requests = ContactRequest::with(self::WITH)
            ->when(
                $user->role?->name === 'supervisor',
                fn ($q) => $q->where('supervisor_id', $user->id),
                fn ($q) => $q->where('requester_id', $user->id)
            )
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate(max(1, min((int) $request->query('per_page', 15), 50)));

        return ContactRequestResource::collection($requests);
    }

    public function store(ContactRequestRequest $request, Post $post): JsonResponse
    {
        Gate::authorize('viewPublic', $post);

        $expert = $request->user();
        $repost = $post->repost;

        abort_if(
            ContactRequest::where('repost_id', $repost->id)->where('requester_id', $expert->id)->exists(),
            422,
            'You have already sent a contact request for this post.'
        );

        $contact = new ContactRequest(['message' => $request->validated('message')]);
        $contact->repost_id = $repost->id;
        $contact->requester_id = $expert->id;               // never from the client
        $contact->supervisor_id = $repost->supervisor_id;   // always the reposting supervisor
        $contact->status = 'pending';

        try {
            $contact->save();
        } catch (UniqueConstraintViolationException) {
            abort(422, 'You have already sent a contact request for this post.');
        }

        Audit::log('contact.requested', $expert, $post);

        $post->loadMissing('currentVersion', 'author');
        $title = $post->currentVersion?->title ?? 'your post';

        // two separate emails: one failing must not stop the other
        $this->notifySafely($repost->supervisor, new ContactRequested($expert->display_name, $expert->institution_name));
        $this->notifySafely($post->author, new PostRecognised($title, $expert->institution_name, $repost->supervisor->display_name));

        return response()->json(['contact_request' => new ContactRequestResource($contact->refresh()->load(self::WITH))], 201);
    }

    public function accept(Request $request, ContactRequest $contactRequest): JsonResponse
    {
        return $this->respond($request, $contactRequest, 'accepted');
    }

    public function decline(Request $request, ContactRequest $contactRequest): JsonResponse
    {
        return $this->respond($request, $contactRequest, 'declined');
    }

    private function respond(Request $request, ContactRequest $contactRequest, string $status): JsonResponse
    {
        Gate::authorize('respond', $contactRequest);

        // one atomic update: a double click or two tabs cannot answer twice
        $changed = ContactRequest::where('id', $contactRequest->id)->where('status', 'pending')
            ->update(['status' => $status, 'responded_at' => now()]);
        abort_if($changed === 0, 422, 'This request was already answered.');

        $contactRequest->load(self::WITH);
        $supervisor = $request->user();
        Audit::log('contact.'.$status, $supervisor, $contactRequest->repost->post);

        $this->notifySafely($contactRequest->requester, new ContactAnswered(
            $status,
            $supervisor->display_name,
            $status === 'accepted' ? $supervisor->email : null
        ));

        if ($status === 'accepted') { // the student is told, but receives no email address
            $post = $contactRequest->repost->post;
            $this->notifySafely($post->author, new ContactApproved(
                $post->currentVersion?->title ?? 'your post',
                $supervisor->display_name
            ));
        }

        return response()->json(['contact_request' => new ContactRequestResource($contactRequest->refresh()->load(self::WITH))]);
    }

    /** A failed email never undoes a saved request. */
    private function notifySafely($user, $notification): void
    {
        try {
            $user->notify($notification);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}