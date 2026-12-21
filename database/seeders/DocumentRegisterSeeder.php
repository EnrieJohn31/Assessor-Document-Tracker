<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DocumentRegisterSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            'td_transfer' => 'Transfer of Tax Declaration',
            'new_declaration' => 'New Declaration / Discovery',
            'td_revision' => 'Revision / Correction of TD',
            'subdivision' => 'Subdivision / Consolidation',
            'building_assessment' => 'Building / Machinery Assessment',
            'td_cancellation' => 'Cancellation of TD',
            'certification' => 'Certification (Landholding / No Property / True Copy)',
            'assessment_appeal' => 'Assessment Appeal / Request for Reassessment',
            'appraisal_request' => 'Appraisal Request (LGU / Court)',
            'incoming_letter' => 'Incoming Letter / Memo',
            'outgoing_letter' => 'Outgoing Letter / Report',
            'other' => 'Other',
        ];

        DB::transaction(function () use ($types): void {
            DB::table('document_types')->insertOrIgnore(
                collect($types)->map(fn (string $name, string $code) => compact('name', 'code'))->values()->all(),
            );

            DB::table('processing_categories')->insertOrIgnore([
                ['code' => 'simple', 'name' => 'Simple', 'working_days' => 3],
                ['code' => 'complex', 'name' => 'Complex', 'working_days' => 7],
                ['code' => 'highly_technical', 'name' => 'Highly Technical', 'working_days' => 20],
            ]);
        });
    }
}
