<?php

namespace App\Http\Controllers;

use App\Models\File;
use App\Models\User;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ShareController extends Controller
{
    /**
     * Show sharing form for file owner
     */
    public function show(File $file)
    {
        // Only owner or admin can manage sharing
        if ($file->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized to manage sharing for this file.');
        }

        // Build current permissions and password settings map for already shared users
        $current = [];
        $passwords = [];
        $sharedUsers = [];
        $revocationStatus = [];
        
        foreach ($file->sharedUsers as $u) {
            $current[$u->id] = $u->pivot->permission;
            $passwords[$u->id] = [
                'has_password' => $u->pivot->isPasswordProtected(),
                'mode' => $u->pivot->password_mode,
            ];
            $revocationStatus[$u->id] = [
                'is_revoked' => $u->pivot->is_revoked,
                'revoked_at' => $u->pivot->revoked_at,
            ];
            $sharedUsers[] = $u;
        }

        // Get pending invitations for this file
        $pendingInvitations = Notification::where('file_id', $file->id)
            ->where('type', 'share_invite')
            ->where('status', 'pending')
            ->with('toUser')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('files.share', [
            'file' => $file,
            'sharedUsers' => $sharedUsers,
            'current' => $current,
            'passwords' => $passwords,
            'revocationStatus' => $revocationStatus,
            'pendingInvitations' => $pendingInvitations,
        ]);
    }

    /**
     * Search users by name (autocomplete endpoint)
     */
    public function searchUsers(Request $request)
    {
        $query = $request->input('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $users = User::where('id', '!=', Auth::id())
            ->where('name', 'LIKE', "%{$query}%")
            ->select('id', 'name')
            ->limit(10)
            ->get();

        return response()->json($users);
    }

    /**
     * Store sharing permissions
     */
    public function store(Request $request, File $file)
    {
        if ($file->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized to manage sharing for this file.');
        }

        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['nullable', 'in:none,read,edit'],
            'passwords' => ['array'],
            'passwords.*' => ['nullable', 'string', 'max:255'],
            'password_modes' => ['array'],
            'password_modes.*' => ['nullable', 'in:once,always'],
        ]);

        $permissions = $data['permissions'] ?? [];
        $passwords = $data['passwords'] ?? [];
        $passwordModes = $data['password_modes'] ?? [];

        Log::info('Share form submitted', [
            'file_id' => $file->id,
            'user_id' => Auth::id(),
            'permissions_count' => count($permissions),
            'permissions' => $permissions,
        ]);

        try {
            // Get existing sharing users
            $existingShares = $file->sharedUsers()->pluck('user_id')->toArray();
            
            // Track created and removed shares
            $createdInvites = [];
            $removedShares = [];
            $updatedShares = [];

            // Process permissions - create notifications for new shares or update existing
            foreach ($permissions as $userId => $perm) {
                if ($perm === 'none' || $perm === null) {
                    // Remove share if exists
                    if (in_array($userId, $existingShares)) {
                        // Check if user is revoked - DO NOT delete revoked users
                        $sharedUser = $file->sharedUsers()->where('user_id', $userId)->first();
                        
                        if ($sharedUser && !$sharedUser->pivot->is_revoked) {
                            // Only detach if NOT revoked (revoked users must stay for restore option)
                            // Cancel any pending notifications
                            Notification::where('file_id', $file->id)
                                ->where('to_user_id', $userId)
                                ->where('status', 'pending')
                                ->delete();
                            
                            // Remove direct access
                            $file->sharedUsers()->detach($userId);
                            $removedShares[] = $userId;
                        }
                    }
                    continue;
                }

                // Check if user already has access (existing share)
                if (in_array($userId, $existingShares)) {
                    // Update existing share
                    $sharedUser = $file->sharedUsers()->where('user_id', $userId)->first();
                    if ($sharedUser) {
                        // Update permission
                        $sharedUser->pivot->permission = $perm;
                        
                        // Update password if provided
                        if (!empty($passwords[$userId])) {
                            $sharedUser->pivot->setPassword($passwords[$userId]);
                        }
                        
                        // Update password mode
                        $sharedUser->pivot->password_mode = $passwordModes[$userId] ?? 'always';
                        
                        $sharedUser->pivot->save();
                        $updatedShares[] = $userId;
                    }
                    continue;
                }

                // Check if this is a new share (not already shared or pending)
                $existingNotification = Notification::where('file_id', $file->id)
                    ->where('to_user_id', $userId)
                    ->whereIn('status', ['pending', 'accepted'])
                    ->first();

                if (!$existingNotification) {
                    // Create new notification
                    $notification = Notification::create([
                        'type' => 'share_invite',
                        'file_id' => $file->id,
                        'from_user_id' => Auth::id(),
                        'to_user_id' => $userId,
                        'status' => 'pending',
                        'token' => Str::random(64),
                        'expires_at' => now()->addDays(7),
                        'message' => json_encode([
                            'permission' => $perm,
                            'password_required' => !empty($passwords[$userId]),
                            'password_hash' => !empty($passwords[$userId]) ? bcrypt($passwords[$userId]) : null,
                            'password_mode' => $passwordModes[$userId] ?? 'always',
                        ]),
                    ]);

                    $createdInvites[] = $userId;

                    Log::info('Share invitation created', [
                        'file_id' => $file->id,
                        'from_user' => Auth::id(),
                        'to_user' => $userId,
                        'notification_id' => $notification->id,
                    ]);
                }
            }

            $message = 'Sharing settings updated.';
            if (count($createdInvites) > 0) {
                $message .= ' ' . count($createdInvites) . ' invitation(s) sent.';
            }
            if (count($updatedShares) > 0) {
                $message .= ' ' . count($updatedShares) . ' share(s) updated.';
            }
            if (count($removedShares) > 0) {
                $message .= ' ' . count($removedShares) . ' share(s) removed.';
            }

            return redirect()->route('files.share.form', $file)->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Failed to update file sharing', ['file_id' => $file->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to update sharing settings: ' . $e->getMessage());
        }
    }

    public function revokeAccess(File $file, User $user)
    {
        // Check if user is the owner
        if ($file->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $sharedUser = $file->sharedUsers()->where('users.id', $user->id)->first();
            
            if (!$sharedUser) {
                return redirect()->route('files.share.form', $file)
                    ->with('error', 'User does not have access to this file.');
            }

            // Check if already revoked
            if ($sharedUser->pivot->is_revoked) {
                return redirect()->route('files.share.form', $file)
                    ->with('info', 'Access is already revoked for this user.');
            }

            // Revoke access
            $sharedUser->pivot->revoke(Auth::id());

            // Log audit
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'access_revoked',
                'description' => "Access revoked for user {$user->name} to file {$file->original_filename}",
                'ip_address' => request()->ip(),
            ]);

            // Notify user
            Notification::create([
                'type' => 'share_revoked',
                'file_id' => $file->id,
                'from_user_id' => Auth::id(),
                'to_user_id' => $user->id,
                'status' => 'pending',
                'message' => json_encode([
                    'file_name' => $file->original_filename,
                    'owner_name' => Auth::user()->name,
                ]),
            ]);

            return redirect()->route('files.share.form', $file)
                ->with('success', "Access revoked for {$user->name}.");
        } catch (\Exception $e) {
            Log::error('Failed to revoke access', [
                'file_id' => $file->id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('files.share.form', $file)
                ->with('error', 'Failed to revoke access: ' . $e->getMessage());
        }
    }

    public function restoreAccess(File $file, User $user)
    {
        // Check if user is the owner
        if ($file->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $sharedUser = $file->sharedUsers()->where('users.id', $user->id)->first();
            
            if (!$sharedUser) {
                return redirect()->route('files.share.form', $file)
                    ->with('error', 'User does not have access to this file.');
            }

            // Check if already active
            if (!$sharedUser->pivot->is_revoked) {
                return redirect()->route('files.share.form', $file)
                    ->with('info', 'Access is already active for this user.');
            }

            // Restore access
            $sharedUser->pivot->restore();

            // Log audit
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'access_restored',
                'description' => "Access restored for user {$user->name} to file {$file->original_filename}",
                'ip_address' => request()->ip(),
            ]);

            // Notify user
            Notification::create([
                'type' => 'share_restored',
                'file_id' => $file->id,
                'from_user_id' => Auth::id(),
                'to_user_id' => $user->id,
                'status' => 'pending',
                'message' => json_encode([
                    'file_name' => $file->original_filename,
                    'owner_name' => Auth::user()->name,
                ]),
            ]);

            return redirect()->route('files.share.form', $file)
                ->with('success', "Access restored for {$user->name}.");
        } catch (\Exception $e) {
            Log::error('Failed to restore access', [
                'file_id' => $file->id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('files.share.form', $file)
                ->with('error', 'Failed to restore access: ' . $e->getMessage());
        }
    }
}
