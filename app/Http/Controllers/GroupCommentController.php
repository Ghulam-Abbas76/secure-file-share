<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\GroupComment;
use App\Models\GroupMember;
use App\Models\GroupNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GroupCommentController extends Controller
{
    public function store(Request $request, Group $group): RedirectResponse
    {
        $user = Auth::user();

        if (! $this->isApprovedMember($group->id, $user->id)) {
            return back()->with('error', 'You must be an approved member to comment in this group.');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $comment = GroupComment::create([
            'group_id' => $group->id,
            'user_id' => $user->id,
            'body' => $data['body'],
        ]);

        $targets = GroupMember::where('group_id', $group->id)
            ->where('status', 'approved')
            ->where('user_id', '!=', $user->id)
            ->pluck('user_id');

        foreach ($targets as $targetId) {
            GroupNotification::create([
                'type' => 'group_comment_added',
                'group_id' => $group->id,
                'from_user_id' => $user->id,
                'to_user_id' => $targetId,
                'status' => 'pending',
                'message' => json_encode([
                    'group' => $group->name,
                    'comment' => str($comment->body)->limit(80)->value(),
                    'by' => $user->name,
                ]),
            ]);
        }

        return back()->with('success', 'Comment posted.');
    }

    public function destroy(Group $group, GroupComment $comment): RedirectResponse
    {
        $user = Auth::user();

        if ($comment->group_id !== $group->id) {
            abort(404);
        }

        if (! $this->isApprovedMember($group->id, $user->id)) {
            return back()->with('error', 'You must be an approved member to modify comments.');
        }

        $canManage = $this->isGroupManager($group->id, $user->id) || $user->isAdmin();
        $isAuthor = $comment->user_id === $user->id;

        if (! ($canManage || $isAuthor)) {
            return back()->with('error', 'You are not allowed to delete this comment.');
        }

        $comment->delete();

        return back()->with('info', 'Comment removed.');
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
