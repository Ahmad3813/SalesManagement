<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

class SalesManagementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $input = [
            'new_company_country' => strtoupper((string) $this->input('new_company_country', 'JO')),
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
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'submission_uuid' => ['nullable', 'uuid'],
            'company_mode' => ['required', 'string', 'in:existing,new'],
            'company_id' => ['exclude_if:company_mode,new', 'required', 'integer', 'exists:companies,id'],
            'new_company_name' => ['exclude_unless:company_mode,new', 'required', 'string', 'max:255'],
            'new_company_location' => ['exclude_unless:company_mode,new', 'required', 'string', 'max:255'],
            'new_company_country' => [
                'exclude_unless:company_mode,new',
                'required',
                'string',
                Rule::in($this->phoneNumberUtil()->getSupportedRegions()),
            ],
            'new_company_phone' => [
                'exclude_unless:company_mode,new',
                'required',
                'string',
                'regex:/^\d+$/',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $region = (string) $this->input('new_company_country', 'JO');

                    if (! $this->isValidPhoneNumber((string) $value, $region)) {
                        $fail('The company phone number is not valid for the selected country.');

                        return;
                    }

                    $internationalPhone = $this->formatPhoneNumber((string) $value, $region);

                    if ($this->companyExistsByPhone($internationalPhone)) {
                        $fail('A company with this phone number already exists. Please select the existing company.');
                    }
                },
            ],
            'representatives' => ['required', 'array', 'min:1'],
            'representatives.*.name' => ['required', 'string', 'max:255'],
            'representatives.*.email' => ['required', 'email', 'max:255', 'distinct'],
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

                    $email = trim((string) $this->input("representatives.{$index}.email", ''));
                    $existingUser = $this->findUserByPhone($internationalPhone);

                    if ($existingUser !== null && strcasecmp((string) $existingUser->email, $email) !== 0) {
                        $fail('A user with this phone number already exists.');
                    }
                },
            ],
            'type' => ['required', 'in:service,tech'],
            'item_id' => ['required', 'integer'],
            'description' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'final_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * Format a phone number into E.164 digits without a leading '+'.
     */
    public function formatPhoneNumber(string $phone, string $region): string
    {
        $phoneNumber = $this->phoneNumberUtil()->parse($phone, $region);

        return ltrim($this->phoneNumberUtil()->format($phoneNumber, PhoneNumberFormat::E164), '+');
    }

    /**
     * Find an existing user whose normalized phone matches the given E.164 phone.
     */
    public function findUserByPhone(string $internationalPhone): ?User
    {
        return User::query()
            ->whereNotNull('phone')
            ->get(['id', 'uuid', 'name', 'email', 'phone'])
            ->first(fn (User $user): bool => $this->normalizeStoredPhoneNumber((string) $user->phone) === $internationalPhone);
    }

    private function companyExistsByPhone(string $internationalPhone): bool
    {
        return Company::query()
            ->pluck('phone')
            ->contains(fn (mixed $phone): bool => $this->normalizeStoredPhoneNumber((string) $phone) === $internationalPhone);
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
            $phoneNumber = $this->phoneNumberUtil()->parse($phone, $region);

            return $this->phoneNumberUtil()->isValidNumberForRegion($phoneNumber, $region);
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
