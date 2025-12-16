<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Group;
use App\Models\GroupMember;

class EnsureGroupMembership
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->route('group')) {
            $group = $request->route('group');
            $user = $request->user();

            if (!$user || !$this->isApprovedMember($user, $group)) {
                abort(403, 'You must be an approved member of this group.');
            }
        }

        return $next($request);
    }

    private function isApprovedMember($user, Group $group): bool
    {
        if ($user->isAdmin() || $group->owner_id === $user->id) {
            return true;
        }

        return GroupMember::where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->exists();
    }
}
