<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Platform\Services\TenantMetricsService;
use App\Modules\Platform\Services\TenantPackageCatalog;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __invoke(TenantMetricsService $metrics, TenantPackageCatalog $packageCatalog): View
    {
        $plans = Schema::hasTable('subscription_plans')
            ? $packageCatalog->all()
            : [];

        return view('bengkel.landing-bengkel', [
            'statistics' => $metrics->landingPageStatistics(),
            'plans' => $plans,
        ]);
    }
}
