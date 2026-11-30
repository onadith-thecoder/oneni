<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /** All users, newest first. Filters: ?role=student ?status=approved ?q=text */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'role' => ['nullable', 'in:student,supervisor,industry_expert,admin'],
            'status' => ['nullable', 'in:pending,approved,rejected,suspended'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $users = User::with('role')
            ->when($request->query('role'), fn ($q, $role) => $q->whereHas('role', fn ($r) => $r->where('name', $role)))
            ->when($request->query('status'), fn ($q, $status) => $q->where('account_status', $status))
            ->when($request->query('q'), function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%'; // typed wildcards are taken literally
                $q->where(fn ($w) => $w->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like));
            })
            ->orderByDesc('id')
            ->paginate(max(1, min((int) $request->query('per_page', 20), 50)))
            ->through(fn ($u) => [
                'id' => $u->id,
                'display_name' => $u->display_name,
                'email' => $u->email,
                'role' => $u->role?->name,
                'account_status' => $u->account_status,
                'institution_name' => $u->institution_name,
                'institution_type' => $u->institution_type,
                'email_verified' => $u->email_verified_at !== null,
                'created_at' => $u->created_at,
            ]);

        return response()->json($users);
    }

    public function suspend(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:300', 'not_regex:/<[^>]*>/'],
        ]);
        $this->guard($request, $user);

        // one atomic step: only an approved account can be suspended
        $changed = User::where('id', $user->id)->where('account_status', 'approved')->update(['account_status' => 'suspended']);
        abort_if($changed === 0, 422, 'Only approved accounts can be suspended.');

        $user->tokens()->delete(); // ends every active session straight away
        Audit::log('user.suspended', $request->user(), $user, ['reason' => $data['reason']]);

        return $this->state($user);
    }

    public function unsuspend(Request $request, User $user): JsonResponse
    {
        $this->guard($request, $user);

        $changed = User::where('id', $user->id)->where('account_status', 'suspended')->update(['account_status' => 'approved']);
        abort_if($changed === 0, 422, 'This account is not suspended.');

        Audit::log('user.unsuspended', $request->user(), $user);

        return $this->state($user);
    }

    private function guard(Request $request, User $user): void
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot do this to your own account.');
        abort_if($user->role?->name === 'admin', 422, 'Admin accounts cannot be changed here.');
    }

    private function state(User $user): JsonResponse
    {
        return response()->json(['user' => ['id' => $user->id, 'account_status' => $user->fresh()->account_status]]);
    }
}