<?php

namespace App\Services\Players;

use Illuminate\Validation\ValidationException;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

final class PhoneNumber
{
    public static function canonical(string $input, ?string $region): string
    {
        $util = PhoneNumberUtil::getInstance();
        $value = trim(strtr($input, array_combine(
            preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        )));
        if (str_starts_with($value, '00')) {
            $value = '+'.substr($value, 2);
        }
        try {
            if (preg_match('/^\+?[0-9 ().-]+$/D', $value)) {
                $number = $util->parse($value, $region);
                if ($util->isValidNumber($number) && ! $number->hasExtension()
                    && (! $region || $number->getCountryCode() === $util->getCountryCodeForRegion($region))) {
                    return $util->format($number, PhoneNumberFormat::E164);
                }
            }
        } catch (NumberParseException $e) {
            // Report a field error, including unknown regions or missing country codes.
        }

        throw ValidationException::withMessages(['phone' => __('access.phone')]);
    }
}
