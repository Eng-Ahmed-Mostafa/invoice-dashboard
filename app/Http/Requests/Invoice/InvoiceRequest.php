<?php

namespace App\Http\Requests\Invoice;

use App\Models\Product;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class InvoiceRequest extends FormRequest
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
        $rules = [
            // A number only has to be unique inside the signed-in user's invoices.
            'invoice_number' => [
                'required',
                Rule::unique('invoices', 'invoice_number')
                    ->where('user_id', Auth::id())
                    ->ignore($this->route('invoice')),
            ],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'products_json' => ['required', 'json', $this->itemsRule()],
            'client_id' => [
                'required',
                Rule::exists('clients', 'id')->where('user_id', Auth::id()),
            ],
        ];

        // The issue date may be in the past: an invoice is often written up after
        // it went out. The due date still cannot come before it.

        return $rules;
    }

    /**
     * The names the form uses, so a message reads "The client field is required."
     * and not "The client id field is required."
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => 'client',
            'products_json' => 'products',
        ];
    }

    /**
     * Validate the decoded line items inside products_json.
     */
    protected function itemsRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $items = json_decode((string) $value, true);

            if (! is_array($items) || $items === []) {
                $fail('Add at least one product to the invoice.');

                return;
            }

            foreach ($items as $item) {
                if (! is_array($item) || empty($item['product_id']) || ! is_numeric($item['product_id'])) {
                    $fail('Every invoice line needs a product.');

                    return;
                }

                $owned = Product::whereKey($item['product_id'])
                    ->where('user_id', Auth::id())
                    ->exists();

                if (! $owned) {
                    $fail('One of the selected products no longer exists.');

                    return;
                }

                if (! isset($item['quantity']) || ! is_numeric($item['quantity']) || (int) $item['quantity'] < 1) {
                    $fail('Every invoice line needs a quantity of at least 1.');

                    return;
                }
            }
        };
    }
}
