<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Directory\Models\Section;
use App\Modules\Routing\Transfer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

class Document extends Model
{
    public const STAGES = [
        'received', 'for_field_inspection', 'for_appraisal', 'for_review', 'for_signature', 'awaiting_client_requirements',
    ];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function originOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'origin_office_id');
    }

    public function holdingOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'holding_office_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** The one unresolved transfer, if the document is on its way somewhere. */
    public function openTransfer(): HasOne
    {
        return $this->hasOne(Transfer::class, 'open_document_id');
    }

    /** Call this on a locked record to reject an action based on an outdated page. */
    public function checkVersion(int $seen): void
    {
        if ($this->version !== $seen) {
            throw ValidationException::withMessages([
                'version' => 'Someone else changed this document after you opened it. Reload the page and try again.',
            ]);
        }
    }
}
