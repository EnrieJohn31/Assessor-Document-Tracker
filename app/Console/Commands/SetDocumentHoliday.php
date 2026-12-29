<?php

namespace App\Console\Commands;

use App\Modules\Documents\RegisterSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class SetDocumentHoliday extends Command
{
    protected $signature = 'tracker:holiday {date : Holiday date in YYYY-MM-DD format} {name : Approved holiday name}';

    protected $description = 'Add or update an approved non-working day for future deadline calculations';

    public function handle(RegisterSettings $settings): int
    {
        $validator = Validator::make([
            'date' => $this->argument('date'),
            'name' => trim($this->argument('name')),
        ], ['date' => ['required', 'date_format:Y-m-d'], 'name' => ['required', 'string', 'max:255']]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $data = $validator->validated();
        $settings->writeHoliday(null, $data['date'], $data['name']);
        $this->info("Saved {$data['date']} for future deadline calculations.");

        return self::SUCCESS;
    }
}
