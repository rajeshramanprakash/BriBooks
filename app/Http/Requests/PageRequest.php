<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content'     => [$this->isMethod('post') ? 'required' : 'sometimes', 'string'],
            'page_number' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
