<?php

namespace App\Http\Controllers;

use App\Models\Group;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display the user dashboard.
     */
    public function index(): View
    {
        $user = Auth::user();
        $fileCount = $user->files()->count();
        $downloadCount = $user->downloadLogs()->count();
        $totalStorage = $user->files()->sum('file_size');

        $myGroups = Group::whereHas('memberLinks', function ($q) use ($user) {
            $q->where('user_id', $user->id)->where('status', 'approved');
        })->latest()->take(5)->get();

        $ownedGroups = Group::where('owner_id', $user->id)->count();

        return view('dashboard', [
            'user' => $user,
            'fileCount' => $fileCount,
            'downloadCount' => $downloadCount,
            'totalStorage' => $totalStorage,
            'myGroups' => $myGroups,
            'ownedGroups' => $ownedGroups,
        ]);
    }
}
