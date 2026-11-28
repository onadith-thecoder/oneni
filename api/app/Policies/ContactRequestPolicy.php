<?php

namespace App\Policies;

use App\Models\ContactRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ContactRequestPolicy
{
    /** Only the supervisor the request was sent to can accept or decline. */
    public function respond(User $user, ContactRequest $contactRequest): Response
    {
        if ($user->id === $contactRequest->supervisor_id) {
            return Response::allow();
        }

        return $user->id === $contactRequest->requester_id ? Response::deny() : Response::denyAsNotFound();
    }
}