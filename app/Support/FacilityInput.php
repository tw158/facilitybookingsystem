<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Support;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
class FacilityInput {
    public const VENUE_TIMEZONE = 'Asia/Kuala_Lumpur';
    public static function filters(array $input): array {
        $filters = Validator::make($input,['search'=>'nullable|string|max:120','type'=>'nullable|string|max:80',
            'sport_type'=>'nullable|string|in:'.implode(',',\App\Models\Facility::SPORT_TYPES),
            'location'=>'nullable|string|max:120','min_capacity'=>'nullable|integer|min:1|max:10000',
            'page'=>'nullable|integer|min:1'])->validate();
        if (($filters['type'] ?? null) !== 'Sports facility') unset($filters['sport_type']);
        return $filters;
    }
    public static function range(array $input, bool $future = true): array {
        $v = Validator::make($input,['from'=>'required|date','to'=>'required|date|after:from'])->validate();
        $from = CarbonImmutable::parse($v['from'],config('app.timezone'))->setTimezone(config('app.timezone'));
        $to = CarbonImmutable::parse($v['to'],config('app.timezone'))->setTimezone(config('app.timezone'));
        if (($future && $from <= now()) || $from->diffInDays($to)>366)
            throw ValidationException::withMessages(['from'=>'Choose a future start and a range no longer than 366 days.']);
        return [$from,$to];
    }
}
