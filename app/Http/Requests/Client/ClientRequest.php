<?php

namespace App\Http\Requests\Client;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('clients', 'email')
                    ->where(fn ($query) => $query->where('user_id', Auth::id()))
                    ->ignore($this->route('client')),
            ],
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:255',
            // Days the client gets to pay; the invoice form adds them to the issue date.
            'payment_terms' => 'nullable|integer|min:0|max:365',
        ];
    }

    /**
     * The names the form uses, so a message reads "The name field is required."
     * and not "The username field is required."
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'username' => 'name',
            'payment_terms' => 'payment terms',
        ];
    }
}
