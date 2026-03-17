<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        return inertia('Vendor/Dashboard', [
            'stats' => [
                'total_products' => 0, // Will be updated when products table exists
                'total_orders' => 0, // Will be updated when orders table exists
                'total_revenue' => 0, // Will be updated when orders table exists
            ]
        ]);
    }
}
