<?php

namespace App\Modules\Documents;

use App\Modules\Directory\Models\Office;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegisterSettingsController
{
    public function __construct(private RegisterSettings $settings) {}

    public function index(Request $request): Response
    {
        $entry = fn (object $row): array => [...(array) $row, 'is_active' => (bool) $row->is_active];

        return Inertia::render('configuration/index', [
            'document_types' => DB::table('document_types')->orderBy('name')->get(['id', 'name', 'is_active'])->map($entry),
            'categories' => DB::table('processing_categories')->orderBy('working_days')->orderBy('name')
                ->get(['id', 'name', 'working_days', 'is_active'])->map($entry),
            'return_reasons' => DB::table('return_reasons')->leftJoin('offices', 'return_reasons.office_id', '=', 'offices.id')
                ->orderBy('offices.name')->orderBy('return_reasons.name')
                ->get(['return_reasons.id', 'return_reasons.name', 'return_reasons.is_active', 'offices.name as office'])->map($entry),
            'offices' => Office::query()->active()->orderBy('name')->get(['id', 'name']),
            'holidays' => DB::table('holidays')->orderByDesc('date')->get(['date', 'name']),
            'status' => $request->session()->get('configuration_status'),
        ]);
    }

    public function storeType(Request $request): RedirectResponse
    {
        $this->settings->add($request->user(), 'document_types', $request->validate([
            'name' => $this->nameRules('document_types'),
        ]));

        return $this->done('Document type added.');
    }

    public function updateType(Request $request, int $type): RedirectResponse
    {
        $data = $request->validate([
            'name' => $this->nameRules('document_types', $type),
            'is_active' => ['required', 'boolean'],
        ]);
        $this->settings->update($request->user(), 'document_types', $type, [
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->done('Document type updated.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => $this->nameRules('processing_categories'),
            'working_days' => $this->workingDayRules(),
        ]);
        $this->settings->add($request->user(), 'processing_categories', [
            'name' => $data['name'],
            'working_days' => (int) $data['working_days'],
        ]);

        return $this->done('Processing category added.');
    }

    public function updateCategory(Request $request, int $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => $this->nameRules('processing_categories', $category),
            'working_days' => $this->workingDayRules(),
            'is_active' => ['required', 'boolean'],
        ]);
        $this->settings->update($request->user(), 'processing_categories', $category, [
            'name' => $data['name'],
            'working_days' => (int) $data['working_days'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->done('Processing category updated.');
    }

    public function storeReason(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'office_id' => ['nullable', 'integer', Rule::exists('offices', 'id')->where('is_active', true)],
            'name' => $this->reasonRules($request->filled('office_id') ? $request->integer('office_id') : null),
        ]);
        $this->settings->add($request->user(), 'return_reasons', [
            'name' => $data['name'],
            'office_id' => isset($data['office_id']) ? (int) $data['office_id'] : null,
        ]);

        return $this->done('Return reason added.');
    }

    public function updateReason(Request $request, int $reason): RedirectResponse
    {
        $officeId = DB::table('return_reasons')->where('id', $reason)->value('office_id');
        $data = $request->validate([
            'name' => $this->reasonRules($officeId, $reason),
            'is_active' => ['required', 'boolean'],
        ]);
        $this->settings->update($request->user(), 'return_reasons', $reason, [
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->done('Return reason updated.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $this->settings->saveHoliday($request->user(), $data['date'], $data['name']);

        return $this->done('Holiday saved.');
    }

    public function destroyHoliday(Request $request, string $date): RedirectResponse
    {
        $this->settings->removeHoliday($request->user(), $date);

        return $this->done('Holiday removed.');
    }

    private function nameRules(string $table, ?int $ignore = null): array
    {
        return ['required', 'string', 'max:255', Rule::unique($table)->ignore($ignore)];
    }

    /** A name may repeat between offices, but not within one office's list or the common list. */
    private function reasonRules(?int $officeId, ?int $ignore = null): array
    {
        return ['required', 'string', 'max:255', Rule::unique('return_reasons')
            ->where(fn ($query) => $query->where('office_id', $officeId))->ignore($ignore)];
    }

    private function workingDayRules(): array
    {
        return ['required', 'integer', 'between:1,365'];
    }

    private function done(string $message): RedirectResponse
    {
        return to_route('configuration.index', status: 303)->with('configuration_status', $message);
    }
}
