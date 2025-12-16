<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\GroupNotification;
use App\Models\FileAccessToken;
use App\Models\File;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        $fileNotifications = Notification::where('to_user_id', $userId)
            ->with(['file', 'fromUser'])
            ->latest()
            ->get();

        $groupNotifications = GroupNotification::where('to_user_id', $userId)
            ->with(['group', 'fromUser'])
            ->latest()
            ->get();

        // Mark unread as read now that user visited the page
        Notification::where('to_user_id', $userId)->whereNull('read_at')->update(['read_at' => now()]);
        GroupNotification::where('to_user_id', $userId)->whereNull('read_at')->update(['read_at' => now()]);

        $unreadCount = 0;

        // Merge collections and sort by created_at desc
        $all = $fileNotifications->merge($groupNotifications)->sortByDesc('created_at');

        return view('notifications.index', [
            'items' => $all,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function accept(Notification $notification)
    {
        if ($notification->to_user_id !== Auth::id()) {
            abort(403);
        }

        if ($notification->status !== 'pending') {
            return back()->with('error', 'This invitation has already been processed.');
        }

        if ($notification->isExpired()) {
            return back()->with('error', 'This invitation has expired.');
        }

        // Update notification status
        $notification->status = 'accepted';
        $notification->save();

        // Extract share details from notification message
        $shareData = json_decode($notification->message, true);
        
        // Create file_user_access record (direct sharing)
        $notification->file->sharedUsers()->attach(Auth::id(), [
            'permission' => $shareData['permission'] ?? 'read',
            'password_hash' => $shareData['password_hash'] ?? null,
            'password_mode' => $shareData['password_mode'] ?? 'always',
        ]);

        // Create access token for tracking
        $token = FileAccessToken::generate(
            $notification->file_id,
            Auth::id(),
            30 // expires in 30 days
        );

        // Generate confirmation code (for future use if needed)
        $code = $token->generateConfirmationCode();

        // Log acceptance
        AuditLog::create([
            'user_id' => Auth::id(),
            'file_id' => $notification->file_id,
            'action' => 'share_accepted',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => json_encode(['notification_id' => $notification->id]),
        ]);

        // TODO: Send confirmation code via email/SMS
        // For now, show it on screen
        
        return redirect()->route('files.shared-with-me')
            ->with('success', "File access granted! You can now view the file.");
    }

    public function decline(Notification $notification)
    {
        if ($notification->to_user_id !== Auth::id()) {
            abort(403);
        }

        if ($notification->status !== 'pending') {
            return back()->with('error', 'This invitation has already been processed.');
        }

        // Update notification status
        $notification->status = 'declined';
        $notification->save();

        // Notify owner
        Notification::create([
            'type' => 'share_declined',
            'file_id' => $notification->file_id,
            'from_user_id' => Auth::id(),
            'to_user_id' => $notification->from_user_id,
            'status' => 'pending',
            'message' => 'A recipient declined access to your file.',
        ]);

        // Log decline
        AuditLog::create([
            'user_id' => Auth::id(),
            'file_id' => $notification->file_id,
            'action' => 'share_declined',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'meta' => json_encode(['notification_id' => $notification->id]),
        ]);

        return back()->with('success', 'File share invitation declined.');
    }

    public function getUnreadCount()
    {
        $userId = Auth::id();

        $fileCount = Notification::where('to_user_id', $userId)
            ->whereNull('read_at')
            ->count();

        $groupCount = GroupNotification::where('to_user_id', $userId)
            ->whereNull('read_at')
            ->count();

        $count = $fileCount + $groupCount;

        Log::info('Unread count checked', [
            'user_id' => $userId,
            'count' => $count,
        ]);

        return response()->json(['count' => $count]);
    }

    public function unreadCount()
    {
        try {
            $userId = Auth::id();
            $fileCount = Notification::where('to_user_id', $userId)->whereNull('read_at')->count();
            $groupCount = GroupNotification::where('to_user_id', $userId)->whereNull('read_at')->count();

            return response()->json(['unread_count' => $fileCount + $groupCount]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error fetching unread notification count: ' . $e->getMessage());
            return response()->json(['error' => 'Could not fetch unread count.'], 500);
        }
    }
}
