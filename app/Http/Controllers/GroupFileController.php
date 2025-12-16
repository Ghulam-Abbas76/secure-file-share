<?php

namespace App\Http\Controllers;

use App\Models\File;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GroupFileController extends Controller
{
    public function store(Request $request, Group $group): RedirectResponse
    {
        $user = Auth::user();

        if (! $this->isApprovedMember($group->id, $user->id)) {
            return back()->with('error', 'You must be an approved member to share files with this group.');
        }

        $data = $request->validate([
            'file_id' => ['required', 'integer', 'exists:files,id'],
        ]);

        $file = File::findOrFail($data['file_id']);

        if ($file->user_id !== $user->id && ! $this->isGroupManager($group->id, $user->id) && ! $user->isAdmin()) {
            return back()->with('error', 'Only file owners or group managers can share this file.');
        }

        $alreadyAttached = $group->files()->where('file_id', $file->id)->exists();
        if ($alreadyAttached) {
            return back()->with('info', 'That file is already shared with this group.');
        }

        DB::transaction(function () use ($group, $file, $user) {
            $group->files()->attach($file->id, ['added_by' => $user->id]);

            $targets = GroupMember::where('group_id', $group->id)
                ->where('status', 'approved')
                ->where('user_id', '!=', $user->id)
                ->pluck('user_id');

            foreach ($targets as $targetId) {
                GroupNotification::create([
                    'type' => 'group_file_shared',
                    'group_id' => $group->id,
                    'from_user_id' => $user->id,
                    'to_user_id' => $targetId,
                    'status' => 'pending',
                    'message' => json_encode([
                        'group' => $group->name,
                        'file' => $file->original_filename,
                        'shared_by' => $user->name,
                    ]),
                ]);
            }
        });

        return back()->with('success', 'File shared with group.');
    }

    public function destroy(Group $group, File $file): RedirectResponse
    {
        $user = Auth::user();

        if (! $this->isApprovedMember($group->id, $user->id)) {
            return back()->with('error', 'You must be an approved member to modify group files.');
        }

        $pivot = $group->files()->where('files.id', $file->id)->first();
        if (! $pivot) {
            return back()->with('error', 'File is not shared with this group.');
        }

        $canManage = $this->isGroupManager($group->id, $user->id) || $user->isAdmin();
        $isOwner = $file->user_id === $user->id;
        $isAdder = $pivot->pivot->added_by === $user->id;

        if (! ($canManage || $isOwner || $isAdder)) {
            return back()->with('error', 'You are not allowed to remove this file.');
        }

        $group->files()->detach($file->id);

        return back()->with('info', 'File removed from group.');
    }

    private function isApprovedMember(int $groupId, int $userId): bool
    {
        return GroupMember::where('group_id', $groupId)
            ->where('user_id', $userId)
            ->where('status', 'approved')
            ->exists();
    }

    private function isGroupManager(int $groupId, int $userId): bool
    {
        return GroupMember::where('group_id', $groupId)
            ->where('user_id', $userId)
            ->whereIn('role', ['owner', 'admin'])
            ->where('status', 'approved')
            ->exists();
    }
}
