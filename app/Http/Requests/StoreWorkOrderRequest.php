<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // permissions will be handled later with Policies
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'mechanic_id' => ['nullable', Rule::exists('users', 'id')->where('role', UserRole::Mechanic->value)],
            'title' => ['required', 'string', 'max:255'],
            'symptoms' => ['required', 'string'],
            'diagnostic_codes' => ['nullable', 'array'],
            'diagnostic_codes.*' => ['string', 'regex:/^[PCBU][0-9A-F]{4}$/'],
            'status' => ['sometimes', Rule::enum(WorkOrderStatus::class)],
            'priority' => ['sometimes', Rule::enum(WorkOrderPriority::class)],
            'mileage_at_intake' => ['required', 'integer', 'min:0'],
            'scheduled_at' => ['nullable', 'date'],
            'mechanic_notes' => ['nullable', 'string'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'final_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mechanic_id.exists' => 'The selected user is not a mechanic.',
            'diagnostic_codes.*.regex' => 'Each diagnostic code must be a valid OBD-II code (e.g. P0300).',
        ];
    }
}
