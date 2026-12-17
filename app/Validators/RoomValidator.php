<?php
declare(strict_types=1);
namespace App\Validators;

final class RoomValidator extends Validator
{
    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:120', 'name_ar' => 'nullable|max:120',
            'description' => 'required|string|min:10|max:2000', 'description_ar' => 'nullable|max:2000',
            'bed_type' => 'required|string|max:60',
            'capacity' => 'required|int|min_value:1|max_value:12',
            'price_per_night' => 'required|numeric|min_value:0|max_value:1000000',
            'quantity' => 'required|int|min_value:1|max_value:500',
        ];
    }
}
