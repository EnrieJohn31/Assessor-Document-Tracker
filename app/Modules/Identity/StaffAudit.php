<?php

namespace App\Modules\Identity;

use App\Models\User;
use App\Modules\Audit\AdminAudit;

class StaffAudit
{
    public static function record(string $action, User $subject, ?User $actor = null, array $details = []): void
    {
        AdminAudit::record($action, $actor, $details, subject: $subject);
    }
}
