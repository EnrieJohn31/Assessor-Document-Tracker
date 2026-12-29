<?php

namespace App\Modules\Documents;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DocumentAmendmentController
{
    public function __construct(private AmendDocument $amend) {}

    public function edit(Document $document): Response
    {
        $this->authorize('correct', $document);
        // Keep the document's current choice in the list even after it has been retired.
        $choices = fn (string $table, int $current, string $order) => DB::table($table)
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $current))
            ->orderBy($order)->get(['id', 'name']);

        return Inertia::render('documents/edit', [
            'document' => $document->only(['id', 'tracking_number', 'version', 'due_on', ...AmendDocument::FIELDS]),
            'document_types' => $choices('document_types', $document->document_type_id, 'name'),
            'categories' => $choices('processing_categories', $document->processing_category_id, 'working_days'),
            'today' => WorkingDays::today(),
        ]);
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('correct', $document);
        $data = $request->validate([
            ...DocumentRules::details(),
            ...$this->amendmentRules(),
        ]);
        $this->amend->correct($request->user(), $document, $data);

        return to_route('documents.show', $document, 303);
    }

    public function dueDate(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('adjustDueDate', $document);
        $data = $request->validate([
            'due_on' => ['required', 'date_format:Y-m-d'],
            ...$this->amendmentRules(),
        ]);
        $this->amend->adjustDueDate($request->user(), $document, $data);

        return to_route('documents.show', $document, 303);
    }

    public function assign(Request $request, Document $document, AssignDocument $assign): RedirectResponse
    {
        $this->authorize('assign', $document);
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'assigned_to' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], ['assigned_to.required' => 'Choose who should have this document.']);
        $assign->execute($request->user(), $document, $data);

        return to_route('documents.show', $document, 303);
    }

    private function authorize(string $ability, Document $document): void
    {
        abort_unless(Gate::allows('view', $document), 404);
        Gate::authorize($ability, $document);
    }

    private function amendmentRules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
