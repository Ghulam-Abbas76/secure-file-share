@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <h2><i class="fas fa-bell"></i> Notifications</h2>
        </div>
    </div>

    @php
        $items = $items ?? collect();
    @endphp

    @if($items->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                <p class="text-muted">No notifications yet.</p>
            </div>
        </div>
    @else
        <div class="card">
            <div class="list-group list-group-flush">
                @foreach($items as $notification)
                    @php
                        $isGroup = $notification instanceof \App\Models\GroupNotification || isset($notification->group_id);
                        $type = $notification->type;
                    @endphp
                    <div class="list-group-item {{ $notification->status === 'pending' ? 'bg-light' : '' }}">
                        <div class="d-flex w-100 justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">
                                    @if(!$isGroup)
                                        @switch($type)
                                            @case('share_invite') <i class="fas fa-share-alt text-primary"></i> File Share Invitation @break
                                            @case('share_declined') <i class="fas fa-times-circle text-danger"></i> Share Declined @break
                                            @case('share_accessed') <i class="fas fa-eye text-success"></i> File Accessed @break
                                            @case('share_revoked') <i class="fas fa-ban text-warning"></i> Access Revoked @break
                                            @case('share_restored') <i class="fas fa-undo text-info"></i> Access Restored @break
                                            @default <i class="fas fa-info-circle"></i> Notification @break
                                        @endswitch
                                    @else
                                        @switch($type)
                                            @case('group_invite') <i class="fas fa-users text-primary"></i> Group Invitation @break
                                            @case('group_invite_accepted') <i class="fas fa-check text-success"></i> Group Invite Accepted @break
                                            @case('group_invite_declined') <i class="fas fa-times text-danger"></i> Group Invite Declined @break
                                            @case('group_join_request') <i class="fas fa-user-plus text-warning"></i> Join Request @break
                                            @case('group_join_approved') <i class="fas fa-check-circle text-success"></i> Join Request Approved @break
                                            @case('group_join_rejected') <i class="fas fa-times-circle text-danger"></i> Join Request Rejected @break
                                            @case('group_member_removed') <i class="fas fa-ban text-danger"></i> Membership Revoked @break
                                            @default <i class="fas fa-info-circle"></i> Group Notification @break
                                        @endswitch
                                    @endif
                                </h6>
                                <p class="mb-1">
                                    @if(!$isGroup)
                                        @if($type === 'share_invite')
                                            <strong>{{ $notification->fromUser->name ?? 'A user' }}</strong> invited you to <strong>{{ $notification->file?->original_filename ?? 'a file (deleted)' }}</strong>
                                        @elseif($type === 'share_declined')
                                            Invitation declined for <strong>{{ $notification->file?->original_filename ?? 'a file (deleted)' }}</strong>
                                        @elseif($type === 'share_accessed')
                                            <strong>{{ $notification->fromUser->name ?? 'A user' }}</strong> accessed <strong>{{ $notification->file?->original_filename ?? 'a file (deleted)' }}</strong>
                                        @elseif($type === 'share_revoked')
                                            Access revoked for <strong>{{ $notification->file?->original_filename ?? 'a file (deleted)' }}</strong>
                                        @elseif($type === 'share_restored')
                                            Access restored for <strong>{{ $notification->file?->original_filename ?? 'a file (deleted)' }}</strong>
                                        @endif
                                    @else
                                        @if(in_array($type, ['group_invite', 'group_invite_accepted', 'group_invite_declined', 'group_join_request', 'group_join_approved', 'group_join_rejected', 'group_member_removed']))
                                            @php
                                                $msg = json_decode($notification->message ?? '{}', true) ?: [];
                                            @endphp
                                            <strong>{{ $notification->group->name ?? 'Group' }}</strong>
                                            @if($type === 'group_invite')
                                                – You were invited (Dept: {{ $msg['department'] ?? 'N/A' }})
                                            @elseif($type === 'group_invite_accepted')
                                                – {{ $msg['member'] ?? 'A member' }} accepted your invite
                                            @elseif($type === 'group_invite_declined')
                                                – {{ $msg['member'] ?? 'A member' }} declined your invite
                                            @elseif($type === 'group_join_request')
                                                – {{ $msg['requester'] ?? 'A user' }} requested to join
                                            @elseif($type === 'group_join_approved')
                                                – Your join request was approved
                                            @elseif($type === 'group_join_rejected')
                                                – Your join request was rejected
                                            @elseif($type === 'group_member_removed')
                                                – Your membership was revoked
                                            @endif
                                        @endif
                                    @endif
                                </p>
                                <small class="text-muted">
                                    <i class="far fa-clock"></i> {{ $notification->created_at->diffForHumans() }}
                                </small>
                            </div>

                            <div class="ms-3">
                                @if(!$isGroup && $type === 'share_invite' && $notification->status === 'pending' && !$notification->isExpired() && $notification->file)
                                    <form action="{{ route('notifications.accept', $notification) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success me-1"><i class="fas fa-check"></i> Accept</button>
                                    </form>
                                    <form action="{{ route('notifications.decline', $notification) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-times"></i> Decline</button>
                                    </form>
                                @elseif($isGroup && $type === 'group_invite' && $notification->status === 'pending' && $notification->group)
                                    @php
                                        $memberStatus = \App\Models\GroupMember::where('group_id', $notification->group_id)
                                            ->where('user_id', Auth::id())
                                            ->value('status');
                                    @endphp
                                    @if($memberStatus === 'invited')
                                        <form action="{{ route('groups.invite.accept', $notification->group) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-success me-1">Accept</button>
                                        </form>
                                        <form action="{{ route('groups.invite.decline', $notification->group) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger">Decline</button>
                                        </form>
                                    @elseif($memberStatus === 'approved')
                                        <span class="badge bg-success">Already Joined</span>
                                    @elseif($memberStatus === 'rejected')
                                        <span class="badge bg-secondary">Declined</span>
                                    @endif
                                @elseif($isGroup && $type === 'group_join_request' && ($notification->group->owner_id === Auth::id() || Auth::user()->isAdmin()))
                                    <a href="{{ route('groups.show', $notification->group) }}" class="btn btn-sm btn-outline-primary">Review</a>
                                @elseif($notification->status === 'accepted')
                                    <span class="badge bg-success">Accepted</span>
                                @elseif($notification->status === 'declined')
                                    <span class="badge bg-secondary">Declined</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($unreadCount > 0)
        <div class="mt-3">
            <p class="text-muted">You have {{ $unreadCount }} unread notification(s).</p>
        </div>
    @endif
</div>
@endsection
