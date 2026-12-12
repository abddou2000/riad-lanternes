<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Availability\StayPeriod;
use Illuminate\Foundation\Http\FormRequest;

final class StoreBookingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'room' => ['required', 'string', 'exists:rooms,slug'],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'nights' => ['required', 'integer', 'min:1', 'max:'.StayPeriod::MAX_NIGHTS],
            'adults' => ['required', 'integer', 'min:1', 'max:16'],
            'children' => ['required', 'integer', 'min:0', 'max:10'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[+\d][\d\s().-]{5,}$/'],
            'country' => ['nullable', 'string', 'size:2'],
            'arrival_time' => ['nullable', 'in:14-17,17-20,20-23,23+'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'extras' => ['nullable', 'array'],
            'extras.*.on' => ['nullable', 'boolean'],
            'extras.*.qty' => ['nullable', 'integer', 'min:1', 'max:16'],
            'accept' => ['accepted'],
            'website' => ['nullable', 'max:0'], // pot de miel anti-robots
        ];
    }

    /** @return array<string,string> */
    public function attributes(): array
    {
        return [
            'first_name' => __('prénom'), 'last_name' => __('nom'), 'email' => __('e-mail'), 'phone' => __('téléphone'),
            'check_in' => __('date d\'arrivée'), 'accept' => __('conditions'),
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return ['accept.accepted' => __('Merci d\'accepter les conditions.'), 'phone.regex' => __('Numéro de téléphone invalide.')];
    }

    /** @return list<array{experience_id:int,quantity:int}> */
    public function extras(): array
    {
        $out = [];
        foreach ((array) $this->validated('extras', []) as $id => $x) {
            if (! empty($x['on'])) {
                $out[] = ['experience_id' => (int) $id, 'quantity' => (int) ($x['qty'] ?? 1)];
            }
        }

        return $out;
    }
}
