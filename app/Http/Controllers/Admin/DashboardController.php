<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetAdminMetrics;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(GetAdminMetrics $metrics): Response
    {
        return Inertia::render('admin/dashboard', [
            'metrics' => $metrics(),
        ]);
    }
}
