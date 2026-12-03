<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentUser;
use App\Models\Queue;
use App\Models\SchoolClass;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $classes = SchoolClass::withCount(['parents', 'queues'])
            ->orderBy('class_name')
            ->get();

        $totalClasses = $classes->count();
        $totalParents = ParentUser::count();
        $totalQueues = Queue::count();

        $recentQueues = Queue::with(['parent', 'schoolClass'])
            ->latest('scanned_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'classes',
            'totalClasses',
            'totalParents',
            'totalQueues',
            'recentQueues'
        ));
    }
}
