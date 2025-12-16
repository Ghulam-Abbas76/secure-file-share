<?php

namespace App\Policies;

use App\Models\File;
use App\Models\Group;
use App\Models\User;
use App\Models\GroupMember;

class GroupFilePolicy
{
    public function view(User $user, File $file): bool
    {
        // Check if file is shared with any group the user is an approved member of
        return GroupMember::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereIn('group_id', function ($q) use ($file) {
                $q->select('group_id')->from('group_files')->where('file_id', $file->id);
            })
            ->exists() || $user->isAdmin();
    }

    public function download(User $user, File $file): bool
    {
        // File owner or manager of group can download
        if ($file->user_id === $user->id || $user->isAdmin()) {
            return true;
        }

        $groupIds = $file->groups()->pluck('group_id');

        if ($groupIds->isEmpty()) {
            return false;
        }

        // Check if user is manager in any of these groups
        return GroupMember::where('user_id', $user->id)
            ->whereIn('group_id', $groupIds)
            ->where('status', 'approved')
            ->whereIn('role', ['owner', 'manager'])
            ->exists();
    }

    public function removeFromGroup(User $user, File $file, Group $group): bool
    {
        // File owner, group owner, or group manager can remove
        if ($file->user_id === $user->id || $group->owner_id === $user->id || $user->isAdmin()) {
            return true;
        }

        return GroupMember::where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->where('role', 'manager')
            ->where('status', 'approved')
            ->exists();
    }
}
