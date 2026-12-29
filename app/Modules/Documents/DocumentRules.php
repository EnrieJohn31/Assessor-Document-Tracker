<?php

namespace App\Modules\Documents;

use Illuminate\Validation\Rule;

class DocumentRules
{
    /** Rules for the descriptive fields shared by intake and corrections. */
    public static function details(): array
    {
        return [
            'received_on' => self::receivedOn(),
            'origin' => ['required', Rule::in(['internal', 'incoming'])],
            'sender' => ['required_if:origin,incoming', 'nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'document_type_id' => ['required', 'integer', 'min:1'],
            'processing_category_id' => ['required', 'integer', 'min:1'],
            'priority' => ['required', Rule::in(['normal', 'urgent'])],
            'legacy_reference' => ['nullable', 'string', 'max:100'],
            'lot_number' => ['nullable', 'string', 'max:100'],
            'tax_declaration_number' => ['nullable', 'string', 'max:100'],
            'property_location' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public static function receivedOn(): array
    {
        return ['required', 'date_format:Y-m-d', 'before_or_equal:'.WorkingDays::today()];
    }
}
