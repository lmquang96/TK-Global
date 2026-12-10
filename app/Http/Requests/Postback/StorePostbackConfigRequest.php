<?php

namespace App\Http\Requests\Postback;

use App\Enums\Postback\PostbackEvent;
use App\Enums\Postback\PostbackMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Services\Postback\PostbackTemplateService;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class StorePostbackConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'campaign_id' => [
                'nullable',
                'integer',
                'exists:campaigns,id',
            ],

            'url' => [
                'required',
                'string',
                'max:4096',
                'regex:/^https?:\/\/[^\s]+$/i',
            ],

            'method' => [
                'required',
                Rule::enum(PostbackMethod::class),
            ],

            'events' => [
                'required',
                'array',
                'min:1',
            ],

            'events.*' => [
                'required',
                'distinct',
                Rule::enum(PostbackEvent::class),
            ],

            'headers' => [
                'nullable',
                'array',
                'max:20',
            ],

            'headers.*' => [
                'required',
                'string',
                'max:2048',
            ],

            'body' => [
                'nullable',
                'array',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'max_attempts' => [
                'sometimes',
                'integer',
                'min:1',
                'max:10',
            ],

            'timeout' => [
                'sometimes',
                'integer',
                'min:1',
                'max:20',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $service = app(PostbackTemplateService::class);

                // Validate URL template
                if ($this->filled('url')) {
                    try {
                        $service->validateUrlTemplate(
                            $this->input('url')
                        );
                    } catch (InvalidArgumentException $e) {
                        $validator->errors()->add(
                            'url',
                            $e->getMessage()
                        );
                    }
                }

                // Validate headers and body
                foreach (['headers', 'body'] as $field) {

                    $value = $this->input($field);

                    if (!is_array($value)) {
                        continue;
                    }

                    try {
                        $service->validateArrayTemplate($value);
                    } catch (InvalidArgumentException $e) {
                        $validator->errors()->add(
                            $field,
                            $e->getMessage()
                        );
                    }
                }
            }
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $service = app(
                \App\Services\Postback\PostbackTemplateService::class
            );

            if ($this->filled('url')) {
                try {
                    $service->validateUrlTemplate(
                        $this->input('url')
                    );
                } catch (\InvalidArgumentException $e) {
                    $validator->errors()->add(
                        'url',
                        $e->getMessage()
                    );
                }
            }

            foreach (['headers', 'body'] as $field) {
                $values = $this->input($field);

                if (!is_array($values)) {
                    continue;
                }

                try {
                    array_walk_recursive(
                        $values,
                        function ($value) use ($service) {
                            if (is_string($value)) {
                                $service->validateTemplate(
                                    $value
                                );
                            }
                        }
                    );
                } catch (\InvalidArgumentException $e) {
                    $validator->errors()->add(
                        $field,
                        $e->getMessage()
                    );
                }
            }
        });
    }
}
