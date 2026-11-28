<?php

namespace App\Http\Requests\Guest;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceRoomOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pin_code' => ['nullable', 'string', 'min:4', 'max:10'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.selected_modifiers' => ['nullable', 'array'],
            'items.*.selected_modifiers.*.group' => ['required_with:items.*.selected_modifiers', 'string', 'max:120'],
            'items.*.selected_modifiers.*.option' => ['required_with:items.*.selected_modifiers', 'string', 'max:160'],
            'items.*.special_notes' => ['nullable', 'string', 'max:300'],
            'payment_method' => ['nullable', Rule::in([
                PaymentMethod::ChargeToRoom->value,
                PaymentMethod::RoomFolio->value,
                PaymentMethod::CardOnDelivery->value,
                PaymentMethod::CashOnDelivery->value,
            ])],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tip_amount' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'special_instructions' => ['nullable', 'string', 'max:1000'],
            'allergy_notes' => ['nullable', 'string', 'max:500'],
            'scheduled_for' => ['nullable', 'date', 'after:now'],
        ];
    }
}
