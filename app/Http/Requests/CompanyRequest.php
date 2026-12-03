<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $input = [
            'phone_country' => strtoupper((string) $this->input('phone_country', 'JO')),
        ];

        $representatives = $this->input('representatives');

        if (is_array($representatives)) {
            foreach ($representatives as $index => $representative) {
                if (! is_array($representative)) {
                    continue;
                }

                $representatives[$index]['country'] = strtoupper((string) ($representative['country'] ?? 'JO'));
            }

            $input['representatives'] = $representatives;
        }

        $this->merge($input);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'phone_country' => [
                'required',
                'string',
                Rule::in($this->phoneNumberUtil()->getSupportedRegions()),
            ],
            'phone' => [
                'required',
                'string',
                'regex:/^\d+$/',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $region = (string) $this->input('phone_country', 'JO');

                    if (! $this->isValidPhoneNumber((string) $value, $region)) {
                        $fail('The company phone number is not valid.');

                        return;
                    }

                    $phone = $this->formatPhoneNumber((string) $value, $region);

                    $exists = Company::query()
                        ->pluck('phone')
                        ->contains(
                            fn (mixed $existingPhone): bool => $this->normalizeStoredPhoneNumber((string) $existingPhone) === $phone
                        );

                    if ($exists) {
                        $fail('A company with this phone number already exists.');
                    }
                },
            ],
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'customer_ids' => ['required_without:representatives', 'nullable', 'array', 'min:1'],
            'customer_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'representatives' => ['required_without:customer_ids', 'nullable', 'array', 'min:1'],
            'representatives.*.name' => ['required', 'string', 'max:255'],
            'representatives.*.email' => ['required', 'email', 'max:255', 'distinct', 'unique:users,email'],
            'representatives.*.country' => [
                'required',
                'string',
                Rule::in($this->phoneNumberUtil()->getSupportedRegions()),
            ],
            'representatives.*.phone' => [
                'required',
                'string',
                'regex:/^\d+$/',
                'min:4',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $index = explode('.', $attribute)[1] ?? null;
                    $region = (string) $this->input("representatives.{$index}.country", 'JO');

                    if (! $this->isValidPhoneNumber((string) $value, $region)) {
                        $fail('The representative phone number is not valid for the selected country.');

                        return;
                    }

                    $internationalPhone = $this->formatPhoneNumber((string) $value, $region);

                    if ($index !== null && $this->hasDuplicateRepresentativePhone((string) $index, $internationalPhone)) {
                        $fail('Duplicate representative phone numbers are not allowed.');

                        return;
                    }

                    if ($this->findUserByPhone($internationalPhone) !== null) {
                        $fail('A user with this phone number already exists.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateUsersRole($validator, 'employee_ids', 'employee', 'The selected user must have the employee role.');
                $this->validateUsersRole($validator, 'customer_ids', 'customer', 'The selected user must have the customer role.');
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_ids.required' => 'Please select at least one sales employee.',
            'employee_ids.min' => 'Please select at least one sales employee.',
            'customer_ids.required_without' => 'Please select at least one existing customer or add a new representative.',
            'representatives.required_without' => 'Please select at least one existing customer or add a new representative.',
        ];
    }

    /**
     * Format a phone number into E.164 digits without a leading '+'.
     */
    public function formatPhoneNumber(string $phone, string $region): string
    {
        $number = $this->phoneNumberUtil()->parse($phone, $region);

        return ltrim($this->phoneNumberUtil()->format($number, PhoneNumberFormat::E164), '+');
    }

    private function validateUsersRole(Validator $validator, string $field, string $roleName, string $errorMessage): void
    {
        $userIds = $this->input($field);

        if (! is_array($userIds) || $userIds === [] || $validator->errors()->has($field)) {
            return;
        }

        $validShapeIds = [];

        foreach ($userIds as $index => $userId) {
            if (! $validator->errors()->has("{$field}.{$index}") && is_numeric($userId)) {
                $validShapeIds[$index] = (int) $userId;
            }
        }

        if ($validShapeIds === []) {
            return;
        }

        $matchingUserIds = User::query()
            ->whereIn('id', array_values($validShapeIds))
            ->whereHas('roles', fn ($query) => $query->where('name', $roleName))
            ->pluck('id')
            ->all();

        foreach ($validShapeIds as $index => $userId) {
            if (! in_array($userId, $matchingUserIds, true)) {
                $validator->errors()->add("{$field}.{$index}", $errorMessage);
            }
        }
    }

    private function findUserByPhone(string $internationalPhone): ?User
    {
        return User::query()
            ->whereNotNull('phone')
            ->get(['id', 'phone'])
            ->first(fn (User $user): bool => $this->normalizeStoredPhoneNumber((string) $user->phone) === $internationalPhone);
    }

    private function hasDuplicateRepresentativePhone(string $currentIndex, string $internationalPhone): bool
    {
        $representatives = $this->input('representatives');

        if (! is_array($representatives)) {
            return false;
        }

        foreach ($representatives as $index => $representative) {
            if ((string) $index === $currentIndex || ! is_array($representative)) {
                continue;
            }

            $otherPhone = (string) ($representative['phone'] ?? '');
            $otherRegion = strtoupper((string) ($representative['country'] ?? 'JO'));

            if ($otherPhone === '' || ! $this->isValidPhoneNumber($otherPhone, $otherRegion)) {
                continue;
            }

            if ($this->formatPhoneNumber($otherPhone, $otherRegion) === $internationalPhone) {
                return true;
            }
        }

        return false;
    }

    private function isValidPhoneNumber(string $phone, string $region): bool
    {
        try {
            $number = $this->phoneNumberUtil()->parse($phone, $region);

            return $this->phoneNumberUtil()->isValidNumberForRegion($number, $region);
        } catch (NumberParseException) {
            return false;
        }
    }

    private function normalizeStoredPhoneNumber(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ((str_starts_with($digits, '0') || str_starts_with($digits, '7')) && $this->isValidPhoneNumber($digits, 'JO')) {
            try {
                return $this->formatPhoneNumber($digits, 'JO');
            } catch (NumberParseException) {
                return $digits;
            }
        }

        return $digits;
    }

    private function phoneNumberUtil(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }
}
