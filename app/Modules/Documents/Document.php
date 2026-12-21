<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Directory\Models\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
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
}
