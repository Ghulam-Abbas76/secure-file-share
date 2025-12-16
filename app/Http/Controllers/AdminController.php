<?php

namespace App\Http\Controllers;

use App\Models\DownloadLog;
use App\Models\User;
use App\Models\File as FileModel;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Pagination\Paginator;
use App\Models\AuditLog;

class AdminController extends Controller
{
    /**
     * Show admin dashboard
     */
    public function dashboard(): View
    {
        $totalUsers = User::count();
        $totalFiles = FileModel::count();
        $totalDownloads = DownloadLog::count();
        $activeFiles = FileModel::where('is_available', true)->count();

        // Recent activity
        $recentDownloads = DownloadLog::with(['user', 'file'])
            ->latest()
            ->limit(10)
            ->get();

        $recentUploads = FileModel::with('user')
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'totalUsers' => $totalUsers,
            'totalFiles' => $totalFiles,
            'totalDownloads' => $totalDownloads,
            'activeFiles' => $activeFiles,
            'recentDownloads' => $recentDownloads,
            'recentUploads' => $recentUploads,
        ]);
    }

    /**
     * View all download logs with search and filtering
     */
    public function downloadLogs(Request $request): View
    {
        $query = DownloadLog::with(['user', 'file']);

        // Search by username or filename
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('user', fn($q) => $q->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('file', fn($q) => $q->where('original_filename', 'like', "%{$search}%"));
        }

        // Filter by user
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        // Filter by file
        if ($request->filled('file_id')) {
            $query->where('file_id', $request->input('file_id'));
        }

        // Date range filter
        if ($request->filled('date_from') && $request->filled('date_to')) {
            $dateFrom = $request->input('date_from');
            $dateTo = $request->input('date_to');
            $query->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
        }

        $logs = $query->latest()->paginate(20);
        $users = User::select('id', 'name')->orderBy('name')->get();
        $files = FileModel::select('id', 'original_filename')->orderBy('original_filename')->get();

        return view('admin.download-logs', [
            'logs' => $logs,
            'users' => $users,
            'files' => $files,
            'search' => $request->input('search'),
            'filters' => $request->only(['user_id', 'file_id', 'date_from', 'date_to']),
        ]);
    }

    /**
     * Manage users
     */
    public function users(Request $request): View
    {
        $query = User::with('role');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->input('role_id'));
        }

        $users = $query->latest()->paginate(20);

        return view('admin.users', ['users' => $users]);
    }

    /**
     * Update user role
     */
    public function updateUserRole(Request $request, User $user)
    {
        $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'department' => ['nullable', 'string', 'max:120'],
        ]);

        $updates = ['role_id' => $request->input('role_id')];
        if ($request->filled('department')) {
            $updates['department'] = $request->input('department');
        }

        $user->update($updates);

        return back()->with('success', 'User role updated successfully.');
    }

    /**
     * Deactivate user (soft delete)
     */
    public function deactivateUser(User $user)
    {
        $user->delete();

        return back()->with('success', 'User deactivated successfully.');
    }

    /**
     * Reactivate user
     */
    public function reactivateUser($userId)
    {
        $user = User::withTrashed()->findOrFail($userId);
        $user->restore();

        return back()->with('success', 'User reactivated successfully.');
    }

    /**
     * View analytics
     */
    public function analytics(): View
    {
        // Downloads per day (last 30 days)
        $downloadsPerDay = DownloadLog::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Uploads per day (last 30 days)
        $uploadsPerDay = FileModel::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Top downloaded files
        $topDownloaded = FileModel::withCount('downloadLogs')
            ->orderByDesc('download_logs_count')
            ->limit(10)
            ->get();

        // Most active users
        $mostActiveUsers = User::withCount('downloadLogs')
            ->orderByDesc('download_logs_count')
            ->limit(10)
            ->get();

        return view('admin.analytics', [
            'downloadsPerDay' => $downloadsPerDay,
            'uploadsPerDay' => $uploadsPerDay,
            'topDownloaded' => $topDownloaded,
            'mostActiveUsers' => $mostActiveUsers,
        ]);
    }

    /**
     * View audit logs with search and filtering (admin only)
     */
    public function auditLogs(Request $request): View
    {
        $query = AuditLog::with(['user', 'file']);

        // Search by username or filename or action
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn($q2) => $q2->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('file', fn($q2) => $q2->where('original_filename', 'like', "%{$search}%"))
                  ->orWhere('action', 'like', "%{$search}%");
            });
        }

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('created_at', [$request->input('date_from').' 00:00:00', $request->input('date_to').' 23:59:59']);
        }

        $logs = $query->latest()->paginate(20);
        $actions = AuditLog::select('action')->distinct()->pluck('action');

        return view('admin.audit-logs', [
            'logs' => $logs,
            'actions' => $actions,
            'search' => $request->input('search'),
            'filters' => $request->only(['action', 'date_from', 'date_to']),
        ]);
    }
}
