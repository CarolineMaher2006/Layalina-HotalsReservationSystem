<?php
declare(strict_types=1);
namespace App\Validators;

final class HotelValidator extends Validator
{
    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:150', 'name_ar' => 'nullable|max:150',
            'city_id' => 'required|int', 'address' => 'required|string|max:255', 'address_ar' => 'nullable|max:255',
            'short_description' => 'required|string|max:220',
            'description' => 'required|string|min:20|max:5000', 'description_ar' => 'nullable|max:5000',
            'star_rating' => 'required|int|min_value:1|max_value:5',
        ];
    }
}
