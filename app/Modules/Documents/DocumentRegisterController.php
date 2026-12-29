<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Identity\StaffRole;
use App\Modules\Routing\RoutingState;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DocumentRegisterController
{
    public function __construct(private DocumentPolicy $policy, private DocumentQueues $queues) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Document::class);
        $staff = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'view' => ['nullable', Rule::in(DocumentQueues::VIEWS)],
            'office' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', 'integer', 'min:1'],
            'section' => ['nullable', 'integer', 'min:0'],
            'stage' => ['nullable', Rule::in(Document::STAGES)],
            'assignee' => ['nullable', 'integer', 'min:1'],
            'date_field' => ['nullable', Rule::in(['received_on', 'due_on'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $term = $filters['search'] ?? '';
        $view = $filters['view'] ?? 'all';
        $allOffices = $staff->role === StaffRole::SystemAdmin;
        $officeId = isset($filters['office']) ? (int) $filters['office'] : null;
        $type = isset($filters['type']) ? (int) $filters['type'] : null;
        $section = isset($filters['section']) ? (int) $filters['section'] : null;
        $today = WorkingDays::today();
        $stage = $filters['stage'] ?? null;
        $assignee = isset($filters['assignee']) ? (int) $filters['assignee'] : null;
        $dateField = $filters['date_field'] ?? 'received_on';
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        // The System Admin picks an office to see its lists. Other staff pick the office that has the document.
        $results = $this->queues->list($staff, $view, $officeId)
            ->with(['holdingOffice:id,code,name', 'openTransfer.fromOffice:id,name', 'openTransfer.toOffice:id,name'])
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $fields) => $fields
                ->whereLike('tracking_number', "%{$term}%")
                ->orWhereLike('legacy_reference', "%{$term}%")
                ->orWhereLike('sender', "%{$term}%")
                ->orWhereLike('subject', "%{$term}%")
                ->orWhereLike('lot_number', "%{$term}%")
                ->orWhereLike('tax_declaration_number', "%{$term}%")))
            ->when($officeId && ! $allOffices, fn (Builder $query) => $query->where('holding_office_id', $officeId))
            ->when($type, fn (Builder $query) => $query->where('document_type_id', $type))
            ->when($section !== null, fn (Builder $query) => $this->queues->inSection($query, $section))
            ->when($stage, fn (Builder $query) => $query->where('work_stage', $stage))
            ->when($assignee, fn (Builder $query) => $query->where('assigned_to', $assignee))
            ->when($from, fn (Builder $query) => $query->where($dateField, '>=', $from))
            ->when($to, fn (Builder $query) => $query->where($dateField, '<=', $to))
            ->when($view === 'needs_action', fn (Builder $query) => $this->queues->mostPressingFirst($query, $staff))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $visible = $this->policy->visibleTo($staff);

        return Inertia::render('documents/index', [
            'documents' => $results->through(fn (Document $document) => $this->summary($document, $today)),
            'filters' => [
                'search' => $term, 'view' => $view, 'office' => $officeId, 'type' => $type, 'section' => $section,
                'stage' => $stage, 'assignee' => $assignee,
                'date_field' => $dateField, 'from' => $from, 'to' => $to,
            ],
            'has_office' => $staff->office_id !== null,
            'to_receive' => $staff->office_id === null ? 0 : $this->queues->list($staff, 'to_receive')->count(),
            'status' => $request->session()->get('register_status'),
            'stages' => Document::STAGES,
            'types' => DB::table('document_types')->orderBy('name')->get(['id', 'name']),
            'sections' => $staff->office?->sections()->active()->orderBy('name')->get(['id', 'name']) ?? [],
            'assignees' => User::query()->whereIn('id', $visible->clone()->select('assigned_to'))
                ->orderBy('name')->get(['id', 'name']),
            'offices' => Office::query()
                ->when(! $allOffices, fn (Builder $query) => $query->whereIn('id', $visible->clone()->select('holding_office_id')))
                ->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Document::class);
        $staff = $request->user();
        $allOffices = $staff->role === StaffRole::SystemAdmin;
        $offices = Office::query()->active()
            ->when(! $allOffices, fn (Builder $query) => $query->whereKey($staff->office_id))
            ->with(['sections' => fn ($query) => $query->active()->orderBy('name')->select('id', 'office_id', 'name')])
            ->orderBy('name')->get(['id', 'code', 'name']);
        $assignees = User::query()->where('is_active', true)->whereIn('office_id', $offices->modelKeys())
            ->orderBy('name')->get(['id', 'name', 'office_id'])->groupBy('office_id');

        return Inertia::render('documents/create', [
            'offices' => $offices,
            'assignees' => (object) $assignees->all(),
            'document_types' => DB::table('document_types')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'categories' => DB::table('processing_categories')->where('is_active', true)->orderBy('working_days')->get(['id', 'name', 'working_days']),
            'all_offices' => $allOffices,
            'today' => WorkingDays::today(),
            'submission_key' => (string) Str::uuid(),
        ]);
    }

    public function preview(Request $request, WorkingDays $calendar): JsonResponse
    {
        Gate::authorize('create', Document::class);
        $data = $request->validate([
            'received_on' => DocumentRules::receivedOn(),
            'processing_category_id' => ['required', 'integer', 'min:1'],
        ]);
        $category = DB::table('processing_categories')->where('is_active', true)->where('id', $data['processing_category_id'])->first();
        if (! $category) {
            throw ValidationException::withMessages(['processing_category_id' => 'Choose an active processing category.']);
        }

        return response()->json(['due_on' => $calendar->deadline($data['received_on'], (int) $category->working_days)]);
    }

    public function store(Request $request, RegisterDocument $register): RedirectResponse
    {
        Gate::authorize('create', Document::class);
        $data = $request->validate([
            'submission_key' => ['required', 'uuid'],
            'office_id' => ['nullable', 'integer', 'min:1'],
            ...DocumentRules::details(),
            'section_id' => ['nullable', 'integer', 'min:1'],
            'assigned_to' => ['nullable', 'integer', 'min:1'],
        ]);
        $document = $register->execute($request->user(), $data);

        return to_route('documents.show', $document, 303);
    }

    public function show(Request $request, Document $document): Response
    {
        $this->checkVisibility($document);
        $document->load(['holdingOffice:id,code,name', 'originOffice:id,code,name', 'section:id,name', 'assignee:id,name']);
        $type = DB::table('document_types')->where('id', $document->document_type_id)->value('name');
        $category = DB::table('processing_categories')->where('id', $document->processing_category_id)->value('name');

        return Inertia::render('documents/show', [
            'document' => [
                ...$this->summary($document, WorkingDays::today()),
                ...$document->only(['origin', 'sender', 'legacy_reference', 'lot_number', 'tax_declaration_number', 'property_location', 'remarks', 'original_due_on', 'work_stage', 'version']),
                'origin_office' => $document->originOffice?->name,
                'section' => $document->section?->name,
                'assignee' => $document->assignee?->name,
                'document_type' => $type,
                'processing_category' => $category,
            ],
            'events' => DocumentHistory::for($document),
            'routing' => RoutingState::panel($request->user(), $document),
            'assignees' => Gate::allows('assign', $document)
                ? AssignDocument::choices($document)->orderBy('name')->get(['id', 'name'])
                : [],
            'can' => [
                'correct' => Gate::allows('correct', $document),
                'adjust_due_date' => Gate::allows('adjustDueDate', $document),
            ],
        ]);
    }

    public function label(Document $document): Response
    {
        $this->checkVisibility($document);
        $url = rtrim(config('documents.qr_base_url'), '/').route('documents.scan', ['token' => $document->qr_token], absolute: false);
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 4), new SvgImageBackEnd));

        return Inertia::render('documents/label', [
            'document_id' => $document->id,
            'tracking_number' => $document->tracking_number,
            'qr_image' => 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($url)),
        ]);
    }

    public function scan(string $token): RedirectResponse
    {
        $document = Document::query()->where('qr_token', $token)->firstOrFail();
        $this->checkVisibility($document);

        return to_route('documents.show', $document);
    }

    private function checkVisibility(Document $document): void
    {
        abort_unless(Gate::allows('view', $document), 404);
    }

    private function summary(Document $document, string $today): array
    {
        return [
            ...$document->only(['id', 'tracking_number', 'subject', 'priority', 'custody_status', 'received_on', 'due_on']),
            'holding_office' => $document->holdingOffice?->name,
            'awaiting_office' => $document->openTransfer?->awaitingOffice()?->name,
            'overdue' => $document->completed_at === null && $document->due_on < $today,
        ];
    }
}
