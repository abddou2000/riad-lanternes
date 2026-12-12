<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class BookExperienceRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'time_slot' => ['nullable', 'in:matin,apres-midi,soir'],
            'people' => ['required', 'integer', 'min:1', 'max:30'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[+0-9 ().-]{6,40}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'accept' => ['accepted'],
            'website' => ['prohibited'], // pot de miel anti-robot
            'idempotency_key' => ['required', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['date' => __('date'), 'people' => __('nombre de personnes'), 'first_name' => __('prénom'), 'last_name' => __('nom'), 'email' => __('e-mail'), 'phone' => __('téléphone'), 'accept' => __('conditions')];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['accept.accepted' => __('Merci d\'accepter les conditions.'), 'phone.regex' => __('Numéro de téléphone invalide.')];
    }
}
