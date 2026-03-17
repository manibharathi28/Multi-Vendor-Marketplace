<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        return inertia('Admin/Dashboard', [
            'stats' => [
                'total_users' => \App\Models\User::count(),
                'total_vendors' => \App\Models\User::role('vendor')->count(),
                'total_buyers' => \App\Models\User::role('buyer')->count(),
            ]
        ]);
    }
}
