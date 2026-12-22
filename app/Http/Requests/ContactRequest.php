<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:150'], 'email' => ['required', 'email:rfc', 'max:255'], 'subject' => ['required', 'string', 'max:200'], 'message' => ['required', 'string', 'min:20', 'max:5000'], 'website' => ['nullable', 'max:0'], 'started_at' => ['required', 'integer', 'min:0']];
    }

    public function after(): array
    {
        return [function ($validator) {
            $started = (int) $this->input('started_at');
            if ($started > now()->timestamp - 2 || $started < now()->subDay()->timestamp) {
                $validator->errors()->add('message', 'Please take a moment, then send your message again.');
            }
        }];
    }
}
