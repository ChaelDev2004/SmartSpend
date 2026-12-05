<?php

namespace App\Support;

class PersonName
{
    public static function looksLikeEmail(?string $value): bool
    {
        $value = trim((string) $value);
        if ($value === '') {
            return false;
        }

        if (str_contains($value, '@')) {
            return true;
        }

        return (bool) filter_var($value, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Validation rules for a person's display name (never an email/Gmail).
     *
     * @return array<int, mixed>
     */
    public static function rules(bool $required = true): array
    {
        $rules = [
            $required ? 'required' : 'nullable',
            'string',
            'max:255',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (self::looksLikeEmail(is_string($value) ? $value : null)) {
                    $fail('Use the instructor\'s real name, not their email or Gmail.');
                }
            },
        ];

        return $rules;
    }

    /**
     * Rules for a single name part (letters, spaces, hyphen, apostrophe).
     *
     * @return array<int, mixed>
     */
    public static function partRules(bool $required = true, int $max = 80): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'max:'.$max,
            'regex:/^[A-Za-zÑñ][A-Za-zÑñ\s\'\.\-]*$/',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (self::looksLikeEmail(is_string($value) ? $value : null)) {
                    $fail('Enter a real name part, not an email.');
                }
            },
        ];
    }

    /**
     * @param  array{first_name?:string,middle_name?:string,last_name?:string,extension_name?:string}  $parts
     */
    public static function compose(array $parts): string
    {
        $chunks = [
            trim((string) ($parts['first_name'] ?? '')),
            trim((string) ($parts['middle_name'] ?? '')),
            trim((string) ($parts['last_name'] ?? '')),
            trim((string) ($parts['extension_name'] ?? '')),
        ];

        return trim(preg_replace('/\s+/', ' ', implode(' ', array_filter($chunks, fn ($v) => $v !== ''))) ?? '');
    }

    /**
     * Best-effort split of a stored full name into form fields.
     *
     * @return array{first_name:string,middle_name:string,last_name:string,extension_name:string}
     */
    public static function parse(?string $fullName): array
    {
        $fullName = trim(preg_replace('/\s+/', ' ', (string) $fullName) ?? '');
        $empty = [
            'first_name' => '',
            'middle_name' => '',
            'last_name' => '',
            'extension_name' => '',
        ];

        if ($fullName === '' || self::looksLikeEmail($fullName)) {
            return $empty;
        }

        $tokens = preg_split('/\s+/', $fullName) ?: [];
        $extension = '';
        $extensions = ['jr', 'jr.', 'sr', 'sr.', 'ii', 'iii', 'iv', 'v'];

        if (count($tokens) >= 2) {
            $lastToken = strtolower(rtrim((string) end($tokens), '.'));
            $lastRaw = (string) end($tokens);
            if (in_array($lastToken, ['jr', 'sr', 'ii', 'iii', 'iv', 'v'], true)
                || in_array(strtolower($lastRaw), $extensions, true)
            ) {
                $extension = array_pop($tokens);
            }
        }

        $first = array_shift($tokens) ?? '';
        $last = count($tokens) ? array_pop($tokens) : '';
        $middle = trim(implode(' ', $tokens));

        return [
            'first_name' => $first,
            'middle_name' => $middle,
            'last_name' => $last,
            'extension_name' => (string) $extension,
        ];
    }

    /**
     * Digits-only phone, max 11 characters.
     */
    public static function normalizePhone(?string $phone): string
    {
        return substr(preg_replace('/\D+/', '', (string) $phone) ?? '', 0, 11);
    }

    /**
     * @return array<int, mixed>
     */
    public static function phoneRules(bool $unique = true, ?int $ignoreUserId = null): array
    {
        $rules = ['required', 'digits:11', 'regex:/^[0-9]{11}$/'];

        if ($unique) {
            if ($ignoreUserId) {
                $rules[] = \Illuminate\Validation\Rule::unique('users', 'phone')->ignore($ignoreUserId);
            } else {
                $rules[] = 'unique:users,phone';
            }
        }

        return $rules;
    }

    public static function safe(?string $name, string $fallback = 'Instructor'): string
    {
        $name = trim((string) $name);

        if ($name === '' || self::looksLikeEmail($name)) {
            return $fallback;
        }

        return $name;
    }
}
