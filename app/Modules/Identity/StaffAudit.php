<?php

namespace App\Modules\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class StaffAudit
{
    public static function record(string $action, User $subject, ?User $actor = null, array $details = []): void
    {
        DB::table('admin_audit_logs')->insert([
            'actor_id' => $actor?->id,
            'actor_office_id' => $actor?->office_id,
            'subject_id' => $subject->id,
            'action' => $action,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
