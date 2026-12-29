<?php

namespace App\Modules\Audit;

use App\Modules\Documents\WorkingDays;
use App\Modules\Identity\StaffRole;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController
{
    private const AREAS = ['staff', 'office', 'section', 'document_type', 'processing_category', 'return_reason', 'holiday'];

    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', Rule::in(self::AREAS)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $term = $filters['search'] ?? '';
        $area = $filters['area'] ?? null;
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        $entries = AdminAudit::entries()
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $fields) => $fields
                ->whereLike('actor.name', "%{$term}%")
                ->orWhereLike('actor.username', "%{$term}%")
                ->orWhereLike('subject.name', "%{$term}%")
                ->orWhereLike('subject.username', "%{$term}%")
                ->orWhereLike('log.target', "%{$term}%")))
            ->when($area, fn (Builder $query) => $query->whereLike('log.action', "{$area}.%"))
            ->when($from, fn (Builder $query) => $query->where('log.created_at', '>=', $this->startOfDay($from)))
            ->when($to, fn (Builder $query) => $query->where('log.created_at', '<', $this->startOfDay($to)->addDay()))
            ->paginate(25)->withQueryString();

        $names = [
            'office_id' => DB::table('offices')->pluck('name', 'id'),
            'section_id' => DB::table('sections')->pluck('name', 'id'),
        ];

        return Inertia::render('audit/index', [
            'entries' => $entries->through(fn (object $entry): array => [
                ...AdminAudit::describe($entry),
                'actor_office' => $entry->actor_office,
                'changes' => array_map(
                    fn (array $change): array => $this->readable($change, $names),
                    AdminAudit::changes(json_decode($entry->details, true, flags: JSON_THROW_ON_ERROR)),
                ),
            ]),
            'filters' => ['search' => $term, 'area' => $area, 'from' => $from, 'to' => $to],
            'areas' => self::AREAS,
        ]);
    }

    private function startOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, WorkingDays::TIMEZONE)->utc();
    }

    private function readable(array $change, array $names): array
    {
        $format = fn (mixed $value): ?string => match (true) {
            $value === null => null,
            isset($names[$change['field']]) => $names[$change['field']][$value] ?? "#{$value}",
            $change['field'] === 'is_active' => $value ? 'Active' : 'Retired',
            $change['field'] === 'role' => match (StaffRole::tryFrom($value)) {
                StaffRole::SystemAdmin => 'System Admin',
                StaffRole::OfficeAdmin => 'Office Admin',
                StaffRole::Staff => 'Staff',
                null => $value,
            },
            default => (string) $value,
        };

        return [
            'field' => match ($change['field']) {
                'office_id' => 'office',
                'section_id' => 'section',
                'is_active' => 'status',
                default => $change['field'],
            },
            'before' => $format($change['before']),
            'after' => $format($change['after']),
        ];
    }
}
