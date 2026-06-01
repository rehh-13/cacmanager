<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $service = new DashboardService($request->user());

        return Inertia::render('Dashboard', [
            'stats'             => $service->getStats(),
            'audits_by_status'  => $service->getAuditsByStatus(),
            'recent_audits'     => $service->getRecentAudits(),
            'audits_by_country' => $service->getAuditsByCountry(),
        ]);
    }
}