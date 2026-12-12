<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Availability\StayPeriod;
use Illuminate\Foundation\Http\FormRequest;

final class SearchAvailabilityRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'check_in' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addMonths(18)->toDateString()],
            'nights' => ['nullable', 'integer', 'min:1', 'max:'.StayPeriod::MAX_NIGHTS],
            'adults' => ['nullable', 'integer', 'min:1', 'max:16'],
            'children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'room' => ['nullable', 'string', 'max:80'],
        ];
    }

    /** @return array<string,string> */
    public function attributes(): array
    {
        return ['check_in' => __('date d\'arrivée'), 'nights' => __('nombre de nuits'), 'adults' => __('adultes'), 'children' => __('enfants')];
    }

    public function period(): ?StayPeriod
    {
        $in = $this->validated('check_in');

        return $in ? StayPeriod::fromNights($in, (int) ($this->validated('nights') ?? 3)) : null;
    }

    public function adults(): int
    {
        return (int) ($this->validated('adults') ?? 2);
    }

    public function children(): int
    {
        return (int) ($this->validated('children') ?? 0);
    }
}
