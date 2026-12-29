<?php

namespace App\Modules\Routing;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transfer extends Model
{
    public const IN_TRANSIT = 'in_transit';

    public const RECEIVED = 'received';

    public const RECALLED = 'recalled';

    public const RETURN_PENDING = 'return_pending';

    public const RETURNED = 'returned';

    public $timestamps = false;

    public function fromOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'from_office_id');
    }

    public function toOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'to_office_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /** The office that must act next on an open transfer. */
    public function awaitingOffice(): ?Office
    {
        return $this->status === self::RETURN_PENDING ? $this->fromOffice : $this->toOffice;
    }
}
