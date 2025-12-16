<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;
use App\Models\GroupMember;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        // Owner or admin always has access
        if ($group->owner_id === $user->id || $user->isAdmin()) {
            return true;
        }

        // Check if user is an approved member
        return GroupMember::where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->exists();
    }

    public function update(User $user, Group $group): bool
    {
        // Only owner can update group (name, description, settings)
        return $group->owner_id === $user->id || $user->isAdmin();
    }

    public function delete(User $user, Group $group): bool
    {
        // Only owner can delete group
        return $group->owner_id === $user->id || $user->isAdmin();
    }

    public function inviteUsers(User $user, Group $group): bool
    {
        // Owner and managers can invite
        return $this->isOwner($user, $group) || $this->isManager($user, $group) || $user->isAdmin();
    }

    public function approveMember(User $user, Group $group): bool
    {
        // Only owner and managers can approve members
        return $this->isOwner($user, $group) || $this->isManager($user, $group) || $user->isAdmin();
    }

    public function rejectMember(User $user, Group $group): bool
    {
        return $this->approveMember($user, $group);
    }

    public function removeMember(User $user, Group $group): bool
    {
        // Owner and managers can remove members
        return $this->isOwner($user, $group) || $this->isManager($user, $group) || $user->isAdmin();
    }

    public function assignRole(User $user, Group $group): bool
    {
        // Only owner can assign roles
        return $group->owner_id === $user->id || $user->isAdmin();
    }

    public function shareFile(User $user, Group $group): bool
    {
        // Owner, manager, and members can share (if allowed by settings)
        // For now, approved members can share
        return GroupMember::where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->exists() || $user->isAdmin();
    }

    public function manageGroupFiles(User $user, Group $group): bool
    {
        // Owner and managers can manage group files (remove, etc)
        return $this->isOwner($user, $group) || $this->isManager($user, $group) || $user->isAdmin();
    }

    public function manageGroupComments(User $user, Group $group): bool
    {
        // Owner and managers can delete any comment; members can delete own
        return true; // Will be checked further in controller
    }

    private function isOwner(User $user, Group $group): bool
    {
        return $group->owner_id === $user->id;
    }

    private function isManager(User $user, Group $group): bool
    {
        return GroupMember::where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->where('role', 'manager')
            ->where('status', 'approved')
            ->exists();
    }
}
