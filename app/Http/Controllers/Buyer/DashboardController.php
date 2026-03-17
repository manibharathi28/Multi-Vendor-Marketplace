<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        return inertia('Buyer/Dashboard', [
            'stats' => [
                'total_orders' => 0, // Will be updated when orders table exists
                'total_cart_items' => 0, // Will be updated when cart table exists
                'recent_orders' => [], // Will be updated when orders table exists
            ]
        ]);
    }
}
