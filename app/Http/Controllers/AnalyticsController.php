<?php

namespace App\Http\Controllers;

use App\Models\File;
use App\Models\DownloadLog;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    /**
     * Display analytics dashboard with charts and statistics
     */
    public function index()
    {
        $user = Auth::user();
        
        // Get statistics
        $stats = [
            'total_files' => File::where('user_id', $user->id)->count(),
            'total_downloads' => DownloadLog::whereHas('file', function($query) use ($user) {
                $query->where('user_id', $user->id);
            })->count(),
            'total_shares' => DB::table('file_user_access')
                ->join('files', 'files.id', '=', 'file_user_access.file_id')
                ->where('files.user_id', $user->id)
                ->whereNull('files.deleted_at')
                ->distinct('file_user_access.file_id')
                ->count('file_user_access.file_id'),
            'total_storage' => File::where('user_id', $user->id)->sum('file_size'),
        ];
        
        // Files uploaded over time (last 7 days)
        $uploadsOverTime = File::where('user_id', $user->id)
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();
            
        // Downloads over time (last 7 days)
        $downloadsOverTime = DownloadLog::whereHas('file', function($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();
            
        // Most downloaded files
        $popularFiles = File::where('user_id', $user->id)
            ->withCount('downloadLogs')
            ->orderByDesc('download_logs_count')
            ->limit(5)
            ->get();
            
        // File type distribution
        $fileTypes = File::where('user_id', $user->id)
            ->select('mime_type', DB::raw('COUNT(*) as count'))
            ->groupBy('mime_type')
            ->get();
            
        // Recent activities
        $recentActivities = AuditLog::where('user_id', $user->id)
            ->with('file')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
        
        return view('analytics.index', compact(
            'stats',
            'uploadsOverTime',
            'downloadsOverTime',
            'popularFiles',
            'fileTypes',
            'recentActivities'
        ));
    }
    
    /**
     * Get live activity feed via AJAX
     */
    public function liveActivity()
    {
        $activities = AuditLog::with(['user', 'file'])
            ->where('created_at', '>=', Carbon::now()->subMinutes(5))
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(function($log) {
                return [
                    'id' => $log->id,
                    'user' => $log->user->name ?? 'Unknown',
                    'action' => $log->action,
                    'file' => $log->file->original_filename ?? 'N/A',
                    'time' => $log->created_at->diffForHumans(),
                    'icon' => $this->getActionIcon($log->action),
                ];
            });
            
        return response()->json($activities);
    }
    
    /**
     * Get chart data via AJAX
     */
    public function chartData(Request $request)
    {
        $type = $request->input('type', 'uploads');
        $days = $request->input('days', 7);
        
        $user = Auth::user();
        $startDate = Carbon::now()->subDays($days);
        
        if ($type === 'uploads') {
            $data = File::where('user_id', $user->id)
                ->where('created_at', '>=', $startDate)
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
                ->groupBy('date')
                ->orderBy('date')
                ->get();
        } else {
            $data = DownloadLog::whereHas('file', function($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->where('created_at', '>=', $startDate)
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
                ->groupBy('date')
                ->orderBy('date')
                ->get();
        }
        
        return response()->json($data);
    }
    
    /**
     * Get icon for action type
     */
    private function getActionIcon($action)
    {
        return match($action) {
            'upload' => 'upload',
            'download' => 'download',
            'share' => 'share',
            'delete' => 'trash',
            'edit' => 'edit',
            default => 'file',
        };
    }
}
