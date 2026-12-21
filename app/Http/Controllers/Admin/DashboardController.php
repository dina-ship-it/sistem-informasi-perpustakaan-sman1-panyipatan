<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\UserStatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(UserStatsService $stats): View
    {
        $counts = $stats->roleCounts();

        return view('admin.dashboard', [
            'totalUsers'    => array_sum($counts),
            'adminCount'    => $counts['admin'],
            'petugasCount'  => $counts['petugas'],
            'kepalaCount'   => $counts['kepala'],
            'guruCount'     => $counts['guru'],
            'siswaCount'    => $counts['siswa'],
            'inactiveCount' => $stats->inactiveCount(),
            'recentUsers'   => $stats->recentUsers(5),
        ]);
    }
}