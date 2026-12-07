<?php

namespace App\Http\Requests\Postback;

use App\Enums\Postback\PostbackEvent;
use App\Enums\Postback\PostbackMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
}