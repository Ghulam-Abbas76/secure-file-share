<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupNotification;
use App\Models\User;
use App\Models\File;
use App\Models\GroupComment;
use App\Policies\GroupPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GroupController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $owned = Group::where('owner_id', $user->id)->orderByDesc('created_at')->get();
        $memberOf = Group::whereHas('memberLinks', function ($q) use ($user) {
            $q->where('user_id', $user->id)->where('status', 'approved');
        })->orderBy('name')->get();

        return view('groups.index', [
            'owned' => $owned,
            'memberOf' => $memberOf,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'department' => ['nullable', 'string', 'max:120'],
        ]);

        $data['owner_id'] = Auth::id();
        $data['department'] = $data['department'] ?? Auth::user()->department;

        $group = Group::create($data);

        GroupMember::create([
            'group_id' => $group->id,
            'user_id' => Auth::id(),
            'role' => 'owner',
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return redirect()->route('groups.show', $group)->with('success', 'Group created.');
    }

    public function show(Group $group)
    {
        $this->authorize('view', $group);

        $group->load([
            'owner:id,name,department',
            'memberLinks.user:id,name,department',
            'memberLinks.inviter:id,name',
            'files' => function ($q) {
                $q->with('user:id,name,department')->orderBy('group_files.created_at', 'desc');
            },
            'comments' => function ($q) {
                $q->with('user:id,name,department')->limit(30);
            },
        ]);

        $approved = $group->memberLinks->where('status', 'approved');
        $invited = $group->memberLinks->where('status', 'invited');
        $pending = $group->memberLinks->where('status', 'pending');

        $viewerLink = $group->memberLinks->firstWhere('user_id', Auth::id());
        $viewerStatus = $viewerLink?->status ?? null;
        $viewerRole = $viewerLink?->role ?? null;

        $userFiles = File::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        $addedByUsers = User::whereIn('id', $group->files->pluck('pivot.added_by')->filter()->unique())
            ->select('id', 'name', 'department')
            ->get()
            ->keyBy('id');

        $isOwner = $group->owner_id === Auth::id();
        $isManager = $isOwner || $viewerLink?->isManager() || Auth::user()->isAdmin();
        $canInvite = $isOwner || $viewerLink?->canInvite() || Auth::user()->isAdmin();
        $canApprove = $isOwner || $viewerLink?->canApproveMember() || Auth::user()->isAdmin();
        $canDelete = $isOwner || Auth::user()->isAdmin();

        return view('groups.show', [
            'group' => $group,
            'approved' => $approved,
            'invited' => $invited,
            'pending' => $pending,
            'viewerStatus' => $viewerStatus,
            'viewerRole' => $viewerRole,
            'userFiles' => $userFiles,
            'groupFiles' => $group->files,
            'addedByUsers' => $addedByUsers,
            'comments' => $group->comments,
            'isOwner' => $isOwner,
            'isManager' => $isManager,
            'canInvite' => $canInvite,
            'canApprove' => $canApprove,
            'canDelete' => $canDelete,
        ]);
    }

    public function searchUsers(Request $request, Group $group)
    {
        $this->authorize('inviteUsers', $group);

        $query = $request->input('q', '');
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $excludedIds = $group->memberLinks()
            ->whereIn('status', ['approved', 'invited', 'pending'])
            ->pluck('user_id');

        $users = User::whereNotIn('id', $excludedIds)
            ->where('id', '!=', Auth::id())
            ->when($group->department, function ($q) use ($group) {
                $q->where('department', $group->department);
            })
            ->where('name', 'like', "%{$query}%")
            ->select('id', 'name', 'department')
            ->limit(10)
            ->get();

        return response()->json($users);
    }

    public function invite(Request $request, Group $group)
    {
        $this->authorize('inviteUsers', $group);

        $data = $request->validate([
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $inviterId = Auth::id();
        $now = now();

        DB::transaction(function () use ($data, $group, $inviterId, $now) {
            foreach ($data['user_ids'] as $userId) {
                // Skip if already active or pending
                $member = GroupMember::where('group_id', $group->id)->where('user_id', $userId)->first();
                if ($member && in_array($member->status, ['approved', 'invited', 'pending'], true)) {
                    continue;
                }

                GroupMember::updateOrCreate(
                    ['group_id' => $group->id, 'user_id' => $userId],
                    [
                        'role' => 'member',
                        'status' => 'invited',
                        'invited_by' => $inviterId,
                        'approved_at' => null,
                    ]
                );

                GroupNotification::create([
                    'type' => 'group_invite',
                    'group_id' => $group->id,
                    'from_user_id' => $inviterId,
                    'to_user_id' => $userId,
                    'status' => 'pending',
                    'message' => json_encode([
                        'group' => $group->name,
                        'department' => $group->department,
                    ]),
                ]);

                AuditLog::create([
                    'user_id' => $inviterId,
                    'action' => 'group_invite_sent',
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'meta' => [
                        'group_id' => $group->id,
                        'invited_user_id' => $userId,
                    ],
                ]);
            }
        });

        return back()->with('success', 'Invitations sent.');
    }

    public function requestJoin(Group $group)
    {
        $user = Auth::user();

        if ($group->department && $user->department && $group->department !== $user->department) {
            return back()->with('error', 'You can only request to join groups in your department.');
        }

        $member = GroupMember::firstOrNew([
            'group_id' => $group->id,
            'user_id' => $user->id,
        ]);

        if (in_array($member->status, ['approved', 'pending', 'invited'], true)) {
            return back()->with('info', 'Your request is already recorded.');
        }

        $member->fill([
            'role' => $member->role ?: 'member',
            'status' => 'pending',
            'invited_by' => null,
            'approved_at' => null,
        ])->save();

        $targets = GroupMember::where('group_id', $group->id)
            ->whereIn('role', ['owner', 'admin'])
            ->where('status', 'approved')
            ->pluck('user_id');

        foreach ($targets as $targetId) {
            GroupNotification::create([
                'type' => 'group_join_request',
                'group_id' => $group->id,
                'from_user_id' => $user->id,
                'to_user_id' => $targetId,
                'status' => 'pending',
                'message' => json_encode([
                    'group' => $group->name,
                    'department' => $group->department,
                    'requester' => $user->name,
                ]),
            ]);
        }

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'group_join_requested',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => [
                'group_id' => $group->id,
            ],
        ]);

        return back()->with('success', 'Join request submitted.');
    }

    public function approveMember(Request $request, Group $group, GroupMember $member)
    {
        $this->authorize('approveMember', $group);
        $this->ensureSameGroup($group, $member);

        $role = $request->input('role', 'member');

        $member->status = 'approved';
        $member->role = $role;
        $member->approved_at = now();
        $member->save();

        GroupNotification::create([
            'type' => 'group_join_approved',
            'group_id' => $group->id,
            'from_user_id' => Auth::id(),
            'to_user_id' => $member->user_id,
            'status' => 'pending',
            'message' => json_encode([
                'group' => $group->name,
                'department' => $group->department,
            ]),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'group_join_approved',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => [
                'group_id' => $group->id,
                'approved_user_id' => $member->user_id,
            ],
        ]);

        return back()->with('success', 'Member approved.');
    }

    public function rejectMember(Group $group, GroupMember $member)
    {
        $this->authorize('rejectMember', $group);
        $this->ensureSameGroup($group, $member);

        $member->status = 'rejected';
        $member->save();

        GroupNotification::create([
            'type' => 'group_join_rejected',
            'group_id' => $group->id,
            'from_user_id' => Auth::id(),
            'to_user_id' => $member->user_id,
            'status' => 'pending',
            'message' => json_encode([
                'group' => $group->name,
                'department' => $group->department,
            ]),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'group_join_rejected',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => [
                'group_id' => $group->id,
                'rejected_user_id' => $member->user_id,
            ],
        ]);

        return back()->with('info', 'Request rejected.');
    }

    public function revokeMember(Group $group, GroupMember $member)
    {
        $this->authorize('removeMember', $group);
        $this->ensureSameGroup($group, $member);

        $member->status = 'removed';
        $member->save();

        GroupNotification::create([
            'type' => 'group_member_removed',
            'group_id' => $group->id,
            'from_user_id' => Auth::id(),
            'to_user_id' => $member->user_id,
            'status' => 'pending',
            'message' => json_encode([
                'group' => $group->name,
                'department' => $group->department,
            ]),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'group_member_removed',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => [
                'group_id' => $group->id,
                'removed_user_id' => $member->user_id,
            ],
        ]);

        return back()->with('info', 'Member revoked.');
    }

    public function acceptInvite(Group $group)
    {
        $userId = Auth::id();
        
        // Check for any member record first
        $anyMember = GroupMember::where('group_id', $group->id)
            ->where('user_id', $userId)
            ->first();
        
        Log::info('Accept invite attempt', [
            'user_id' => $userId,
            'group_id' => $group->id,
            'member_exists' => $anyMember ? 'yes' : 'no',
            'member_status' => $anyMember?->status,
        ]);

        if ($anyMember && $anyMember->status === 'approved') {
            return back()->with('info', 'You are already a member of this group.');
        }

        if ($anyMember && $anyMember->status === 'rejected') {
            return back()->with('error', 'Your previous invitation was declined. Contact the group owner.');
        }

        $member = GroupMember::where('group_id', $group->id)
            ->where('user_id', $userId)
            ->where('status', 'invited')
            ->first();

        if (! $member) {
            return back()->with('error', 'No pending invitation found. You may have already responded or the invitation was revoked.');
        }

        $member->status = 'approved';
        $member->approved_at = now();
        $member->save();

        // Mark the notification as accepted
        GroupNotification::where('group_id', $group->id)
            ->where('to_user_id', $userId)
            ->where('type', 'group_invite')
            ->where('status', 'pending')
            ->update(['status' => 'accepted']);

        // Notify owner
        GroupNotification::create([
            'type' => 'group_invite_accepted',
            'group_id' => $group->id,
            'from_user_id' => $userId,
            'to_user_id' => $group->owner_id,
            'status' => 'pending',
            'message' => json_encode([
                'group' => $group->name,
                'member' => Auth::user()->name,
            ]),
        ]);

        return redirect()->route('groups.show', $group)->with('success', 'You have joined the group.');
    }

    public function declineInvite(Group $group)
    {
        $userId = Auth::id();
        
        $anyMember = GroupMember::where('group_id', $group->id)
            ->where('user_id', $userId)
            ->first();

        if ($anyMember && in_array($anyMember->status, ['approved', 'rejected'])) {
            return back()->with('info', 'Invitation already processed.');
        }

        $member = GroupMember::where('group_id', $group->id)
            ->where('user_id', $userId)
            ->where('status', 'invited')
            ->first();

        if (! $member) {
            return back()->with('error', 'No pending invitation found.');
        }

        $member->status = 'rejected';
        $member->save();

        // Mark notification as declined
        GroupNotification::where('group_id', $group->id)
            ->where('to_user_id', $userId)
            ->where('type', 'group_invite')
            ->where('status', 'pending')
            ->update(['status' => 'declined']);

        GroupNotification::create([
            'type' => 'group_invite_declined',
            'group_id' => $group->id,
            'from_user_id' => $userId,
            'to_user_id' => $group->owner_id,
            'status' => 'pending',
            'message' => json_encode([
                'group' => $group->name,
                'member' => Auth::user()->name,
            ]),
        ]);

        return back()->with('info', 'Invitation declined.');
    }

    protected function ensureSameGroup(Group $group, GroupMember $member): void
    {
        if ($member->group_id !== $group->id) {
            abort(404);
        }
    }

    public function updateRole(Request $request, Group $group, GroupMember $member)
    {
        $this->authorize('assignRole', $group);
        $this->ensureSameGroup($group, $member);

        $data = $request->validate([
            'role' => ['required', 'in:member,manager'],
        ]);

        // Owner cannot be demoted
        if ($member->role === 'owner') {
            return back()->with('error', 'Cannot change the owner role.');
        }

        $member->update(['role' => $data['role']]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'group_member_role_updated',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => [
                'group_id' => $group->id,
                'member_user_id' => $member->user_id,
                'new_role' => $data['role'],
            ],
        ]);

        return back()->with('success', 'Member role updated.');
    }

    public function deleteGroup(Group $group)
    {
        $this->authorize('delete', $group);

        $groupName = $group->name;

        $group->memberLinks()->delete();
        $group->notifications()->delete();
        $group->files()->detach();
        $group->comments()->delete();
        $group->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'group_deleted',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => ['group_name' => $groupName],
        ]);

        return redirect()->route('groups.index')->with('success', 'Group deleted.');
    }
}
