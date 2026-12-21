<?php

namespace App\Modules\Identity;

enum StaffRole: string
{
    case SystemAdmin = 'system_admin';
    case OfficeAdmin = 'office_admin';
    case Staff = 'staff';
}
