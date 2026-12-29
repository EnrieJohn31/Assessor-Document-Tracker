<?php

namespace App\Modules\Dashboard;

use App\Modules\Documents\Document;
use App\Modules\Documents\WorkingDays;
use App\Modules\Identity\StaffRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function __invoke(Request $request, OfficeDashboard $office, MunicipalityDashboard $municipality): Response
    {
        Gate::authorize('viewAny', Document::class);
        $staff = $request->user();
        [$page, $contents] = $staff->role === StaffRole::SystemAdmin
            ? ['dashboard/municipality', $municipality->for($staff)]
            : ['dashboard/office', $office->for($staff)];

        return Inertia::render($page, [
            'today' => WorkingDays::today(),
            'loaded_at' => now()->toIso8601String(),
            ...$contents,
        ]);
    }
}
