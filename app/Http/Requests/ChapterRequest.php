<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'       => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:255'],
            'order_index' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
