<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Identity\StaffRole;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonImmutable;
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
    public function __construct(private DocumentPolicy $policy) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Document::class);
        $staff = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'view' => ['nullable', Rule::in(['all', 'mine', 'overdue'])],
            'office' => ['nullable', 'integer', 'min:1'],
        ]);
        $term = $filters['search'] ?? '';
        $view = $filters['view'] ?? 'all';
        $allOffices = $staff->role === StaffRole::SystemAdmin;
        $officeId = $allOffices && isset($filters['office']) ? (int) $filters['office'] : null;
        $today = WorkingDays::today();

        $results = $this->policy->visibleTo($staff)
            ->with('holdingOffice:id,code,name')
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $fields) => $fields
                ->whereLike('tracking_number', "%{$term}%")
                ->orWhereLike('legacy_reference', "%{$term}%")
                ->orWhereLike('sender', "%{$term}%")
                ->orWhereLike('subject', "%{$term}%")
                ->orWhereLike('lot_number', "%{$term}%")
                ->orWhereLike('tax_declaration_number', "%{$term}%")))
            ->when($officeId, fn (Builder $query) => $query->where('holding_office_id', $officeId))
            ->when($view === 'mine', fn (Builder $query) => $query->where('assigned_to', $staff->id))
            ->when($view === 'overdue', fn (Builder $query) => $query->whereNull('completed_at')->where('due_on', '<', $today))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('documents/index', [
            'documents' => $results->through(fn (Document $document) => $this->summary($document, $today)),
            'filters' => ['search' => $term, 'view' => $view, 'office' => $officeId],
            'offices' => $allOffices ? Office::query()->orderBy('name')->get(['id', 'name', 'code']) : [],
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
            'received_on' => $this->dateRules(),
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
            'received_on' => $this->dateRules(),
            'origin' => ['required', Rule::in(['internal', 'incoming'])],
            'sender' => ['required_if:origin,incoming', 'nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'document_type_id' => ['required', 'integer', 'min:1'],
            'processing_category_id' => ['required', 'integer', 'min:1'],
            'priority' => ['required', Rule::in(['normal', 'urgent'])],
            'section_id' => ['nullable', 'integer', 'min:1'],
            'assigned_to' => ['nullable', 'integer', 'min:1'],
            'legacy_reference' => ['nullable', 'string', 'max:100'],
            'lot_number' => ['nullable', 'string', 'max:100'],
            'tax_declaration_number' => ['nullable', 'string', 'max:100'],
            'property_location' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);
        $document = $register->execute($request->user(), $data);

        return to_route('documents.show', $document, 303);
    }

    public function show(Document $document): Response
    {
        $this->checkVisibility($document);
        $document->load(['holdingOffice:id,code,name', 'originOffice:id,code,name', 'section:id,name', 'assignee:id,name']);
        $type = DB::table('document_types')->where('id', $document->document_type_id)->value('name');
        $category = DB::table('processing_categories')->where('id', $document->processing_category_id)->value('name');
        $events = DB::table('document_events')->join('users', 'document_events.actor_id', '=', 'users.id')
            ->join('offices', 'document_events.office_id', '=', 'offices.id')
            ->where('document_events.document_id', $document->id)
            ->orderByDesc('occurred_at')->orderByDesc('document_events.id')
            ->get(['document_events.id', 'action', 'occurred_at', 'users.name as actor', 'offices.name as office'])
            ->map(fn (object $event) => [
                ...((array) $event),
                'occurred_at' => CarbonImmutable::parse($event->occurred_at, 'UTC')->toIso8601String(),
            ]);

        return Inertia::render('documents/show', [
            'document' => [
                ...$this->summary($document, WorkingDays::today()),
                ...$document->only(['origin', 'sender', 'legacy_reference', 'lot_number', 'tax_declaration_number', 'property_location', 'remarks', 'original_due_on', 'work_stage']),
                'origin_office' => $document->originOffice?->name,
                'section' => $document->section?->name,
                'assignee' => $document->assignee?->name,
                'document_type' => $type,
                'processing_category' => $category,
            ],
            'events' => $events,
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

    private function dateRules(): array
    {
        return ['required', 'date_format:Y-m-d', 'before_or_equal:'.WorkingDays::today()];
    }

    private function summary(Document $document, string $today): array
    {
        return [
            ...$document->only(['id', 'tracking_number', 'subject', 'priority', 'custody_status', 'received_on', 'due_on']),
            'holding_office' => $document->holdingOffice?->name,
            'overdue' => $document->completed_at === null && $document->due_on < $today,
        ];
    }
}
