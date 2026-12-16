<?php

namespace App\Modules\Directory\Http;

use App\Modules\Directory\Models\Office;
use App\Modules\Directory\Models\Section;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inertia\Inertia;
use Inertia\Response;

class OfficeDirectoryController
{
    public function __invoke(): Response
    {
        $offices = Office::query()
            ->active()
            ->select('id', 'code', 'name')
            ->with(['sections' => fn (HasMany $sections) => $sections
                ->active()
                ->select('office_id', 'code', 'name')
                ->orderBy('name')])
            ->orderBy('name')
            ->get();

        return Inertia::render('directory/index', [
            'offices' => $offices->map(fn (Office $office): array => [
                'code' => $office->code,
                'name' => $office->name,
                'sections' => $office->sections->map(fn (Section $section): array => [
                    'code' => $section->code,
                    'name' => $section->name,
                ])->all(),
            ])->all(),
        ]);
    }
}
