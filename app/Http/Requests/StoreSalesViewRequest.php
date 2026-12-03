<?php

namespace App\Http\Requests;

use App\Models\Company;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

class StoreSalesViewRequest extends FormRequest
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
                if (!is_array($representative)) {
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

                    if (!$this->isValidPhoneNumber((string) $value, $region)) {
                        $fail('The company phone number is not valid for the selected country.');

                        return;
                    }

                    $internationalPhone = $this->formatPhoneNumber((string) $value, $region);
                    $phoneAlreadyExists = Company::query()
                        ->pluck('phone')
                        ->contains(fn(mixed $phone): bool => $this->normalizeStoredPhoneNumber((string) $phone) === $internationalPhone);

                    if ($phoneAlreadyExists) {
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

                    if (!$this->isValidPhoneNumber((string) $value, $region)) {
                        $fail('The representative phone number is not valid for the selected country.');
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

    public function formatPhoneNumber(string $phone, string $region): string
    {
        $phoneNumber = $this->phoneNumberUtil()->parse($phone, $region);

        return ltrim($this->phoneNumberUtil()->format($phoneNumber, PhoneNumberFormat::E164), '+');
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
        $phone = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($phone, '0') || str_starts_with($phone, '7')) {
            try {
                return $this->formatPhoneNumber($phone, 'JO');
            } catch (NumberParseException) {
                return $phone;
            }
        }

        return $phone;
    }

    private function phoneNumberUtil(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }
}
