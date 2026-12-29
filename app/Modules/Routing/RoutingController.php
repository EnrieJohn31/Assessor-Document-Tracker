<?php

namespace App\Modules\Routing;

use App\Modules\Documents\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RoutingController
{
    public function __invoke(Request $request, Document $document, string $action, RouteDocument $route): RedirectResponse
    {
        if (! Gate::allows('view', $document)) {
            // A recall ends the destination's access. Explain that to staff who still had the page open.
            abort_unless(Transfer::query()->where('document_id', $document->id)
                ->where('to_office_id', $request->user()->office_id)->exists(), 404);

            return to_route('documents.index', status: 303)
                ->with('register_status', 'The sending office recalled that document, so nothing was changed.');
        }

        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
            ...match ($action) {
                'forward' => ['office_id' => ['required', 'integer', 'min:1']],
                'return' => [
                    'reasons' => ['required', 'array', 'max:50'],
                    'reasons.*' => ['required', 'integer', 'distinct'],
                ],
                'complete' => ['outcome' => ['required', Rule::in(['released', 'closed'])]],
                default => [],
            },
        ], [
            'office_id.required' => 'Choose the office to send this to.',
            'reasons.required' => 'Choose at least one reason.',
            'outcome.required' => 'Choose how this document was finished.',
        ]);
        $route->execute($request->user(), $document, $action, $data);

        return to_route('documents.show', $document, 303);
    }
}
