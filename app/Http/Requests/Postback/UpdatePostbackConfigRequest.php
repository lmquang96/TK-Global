<?php

namespace App\Http\Requests\Postback;

class UpdatePostbackConfigRequest extends StorePostbackConfigRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        foreach ($rules as $field => $fieldRules) {
            if (!str_contains($field, '.')) {
                $rules[$field] = array_values(
                    array_unique([
                        'sometimes',
                        ...$fieldRules,
                    ], SORT_REGULAR)
                );
            }
        }

        return $rules;
    }
}