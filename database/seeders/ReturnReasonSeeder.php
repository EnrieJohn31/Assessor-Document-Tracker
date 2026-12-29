<?php

namespace Database\Seeders;

use App\Modules\Directory\Models\Office;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReturnReasonSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            ['code' => 'missing_receipt', 'name' => 'Missing receipt', 'office_id' => null],
            ['code' => 'missing_mayor_signature', 'name' => "Missing Mayor's signature", 'office_id' => null],
            ['code' => 'missing_documentary_stamp', 'name' => 'Missing documentary stamp', 'office_id' => null],
        ];
        $accounting = Office::query()->where('code', 'ACCTG')->value('id');
        if ($accounting) {
            $reasons[] = ['code' => 'missing_obligation_request', 'name' => 'Missing Obligation Request', 'office_id' => $accounting];
        }

        DB::table('return_reasons')->insertOrIgnore($reasons);
    }
}
