<?php

namespace Database\Seeders;

use App\Modules\Directory\Models\Office;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OfficeDirectorySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            // Office codes and names from the LGU Document Tracker Setup Guide, section 5.
            $offices = [
                'MO' => "Mayor's Office",
                'VMO' => "Vice Mayor's Office",
                'ACCTG' => 'Accounting Office',
                'BUDGET' => 'Budget Office',
                'MTO' => "Municipal Treasurer's Office",
                'RHU' => 'Rural Health Unit',
                'LCR' => 'Local Civil Registry',
                'MAO' => 'Municipal Agriculture Office',
                'PESO' => 'Public Employment Service Office',
                'MEO' => "Municipal Engineer's Office",
                'WATER' => 'Waterworks',
                'MPDC' => 'Municipal Planning and Development Office',
                'ASSR' => "Municipal Assessor's Office",
                'SB' => 'Sangguniang Bayan',
                'SBSEC' => 'Office of the SB Secretary',
                'NUTRI' => 'Nutrition Office',
                'MDRRMO' => 'MDRRM Office',
                'PNP' => 'PNP Cortes',
                'DEPED' => 'DepEd Cortes',
                'BFP' => 'BFP Cortes (Fire Station)',
            ];

            foreach ($offices as $code => $name) {
                Office::query()->firstOrCreate(['code' => $code], ['name' => $name]);
            }

            $assessor = Office::query()->where('code', 'ASSR')->firstOrFail();

            // Section names come from the Assessor prototype. Use stable codes for future assignments.
            $sections = [
                'RECORDS' => 'Records',
                'APPRAISAL' => 'Appraisal and Assessment',
                'TAX-MAPPING' => 'Tax Mapping',
                'RELEASING' => 'Releasing',
                'ASSESSOR-OFFICE' => 'Office of the Assessor',
            ];

            foreach ($sections as $code => $name) {
                $assessor->sections()->firstOrCreate(['code' => $code], ['name' => $name]);
            }
        });
    }
}
