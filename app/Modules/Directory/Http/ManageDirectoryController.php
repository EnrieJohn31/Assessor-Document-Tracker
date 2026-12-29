<?php

namespace App\Modules\Directory\Http;

use App\Modules\Directory\DirectoryEditor;
use App\Modules\Directory\Models\Office;
use App\Modules\Directory\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ManageDirectoryController
{
    public function __construct(private DirectoryEditor $directory) {}

    public function index(Request $request): Response
    {
        return Inertia::render('directory/manage', [
            'offices' => Office::query()
                ->with(['sections' => fn ($query) => $query->orderBy('name')->select('id', 'office_id', 'code', 'name', 'is_active')])
                ->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
            'status' => $request->session()->get('directory_status'),
        ]);
    }

    public function storeOffice(Request $request): RedirectResponse
    {
        $this->normalizeCode($request);
        $this->directory->addOffice($request->user(), $request->validate([
            'code' => [...$this->codeRules(16), Rule::unique('offices')],
            'name' => ['required', 'string', 'max:255', Rule::unique('offices')],
        ]));

        return $this->done('Office added.');
    }

    public function updateOffice(Request $request, Office $office): RedirectResponse
    {
        $this->directory->updateOffice($request->user(), $office, $this->details($request, $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('offices')->ignore($office)],
            'is_active' => ['required', 'boolean'],
        ])));

        return $this->done('Office updated.');
    }

    public function storeSection(Request $request, Office $office): RedirectResponse
    {
        $this->normalizeCode($request);
        $this->directory->addSection($request->user(), $office, $request->validate([
            'code' => [...$this->codeRules(32), Rule::unique('sections')->where('office_id', $office->id)],
            'name' => ['required', 'string', 'max:255', Rule::unique('sections')->where('office_id', $office->id)],
        ]));

        return $this->done('Section added.');
    }

    public function updateSection(Request $request, Section $section): RedirectResponse
    {
        $this->directory->updateSection($request->user(), $section, $this->details($request, $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('sections')->where('office_id', $section->office_id)->ignore($section)],
            'is_active' => ['required', 'boolean'],
        ])));

        return $this->done('Section updated.');
    }

    private function normalizeCode(Request $request): void
    {
        $request->merge(['code' => Str::upper($request->string('code')->trim()->value())]);
    }

    private function codeRules(int $max): array
    {
        return ['required', 'string', 'regex:/^[A-Z0-9][A-Z0-9-]*$/D', "max:{$max}"];
    }

    private function details(Request $request, array $data): array
    {
        return ['name' => $data['name'], 'is_active' => $request->boolean('is_active')];
    }

    private function done(string $message): RedirectResponse
    {
        return to_route('directory.manage', status: 303)->with('directory_status', $message);
    }
}
