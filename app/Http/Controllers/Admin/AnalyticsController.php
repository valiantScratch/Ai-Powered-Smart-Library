<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(AnalyticsService $analytics): View
    {
        return view('admin.analytics.index', [
            'mostBorrowed' => $analytics->mostBorrowed(),
            'mostReserved' => $analytics->mostReserved(),
            'leastUsed' => $analytics->leastUsed(),
            'purchaseRecommendations' => $analytics->purchaseRecommendations(),
        ]);
    }
}
