<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

class StoreUserRequest extends FormRequest
{
    private function phoneNumberUtil(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }

    public function authorize(): bool
    {
        return true;
    }

    private function isValidPhoneNumber(string $phone, string $region): bool
    {
        try {
            $phoneNumber = $this->phoneNumberUtil()->parse($phone, $region);

            return $this->phoneNumberUtil()
                ->isValidNumberForRegion($phoneNumber, $region);
        } catch (NumberParseException) {
            return false;
        }
    }

    public function formatPhoneNumber(string $phone, string $region): string
    {
        $phoneNumber = $this->phoneNumberUtil()->parse($phone, $region);

        return ltrim($this->phoneNumberUtil()->format($phoneNumber, PhoneNumberFormat::E164), '+');
    }

    public function rules(): array
    {

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_country' => ['required_with:phone', 'nullable', 'string', Rule::in($this->phoneNumberUtil()->getSupportedRegions())],
            'phone' => [
                'nullable',
                'string',
                'regex:/^\d+$/',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    if (
                        ! $this->isValidPhoneNumber(
                            (string) $value,
                            (string) $this->input('phone_country', 'JO')
                        )
                    ) {
                        $fail('The user phone number is not valid for the selected country.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'exists:roles,name'],
        ];
    }
}
