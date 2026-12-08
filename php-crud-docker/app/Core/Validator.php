<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small rule-based validator.
 * Rules: required, email, max:N, min:N, digits, in:a,b,c, between:a,b, date, phone, regex:/x/
 * Messages come from the language files (validation.*).
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data, private array $rules, private array $labels = [])
    {
    }

    public function passes(): bool
    {
        foreach ($this->rules as $field => $rules) {
            $value = trim((string)($this->data[$field] ?? ''));
            $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));

            foreach (explode('|', $rules) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);

                if ($name !== 'required' && $value === '') {
                    continue; // optional & empty: skip other rules
                }

                $message = match ($name) {
                    'required' => $value === '' ? __('validation.required', ['label' => $label]) : null,
                    'email'    => !filter_var($value, FILTER_VALIDATE_EMAIL) ? __('validation.email', ['label' => $label]) : null,
                    'max'      => mb_strlen($value) > (int)$arg ? __('validation.max', ['label' => $label, 'n' => $arg]) : null,
                    'min'      => mb_strlen($value) < (int)$arg ? __('validation.min', ['label' => $label, 'n' => $arg]) : null,
                    'digits'   => !ctype_digit($value) ? __('validation.digits', ['label' => $label]) : null,
                    'in'       => !in_array($value, explode(',', $arg), true) ? __('validation.in', ['label' => $label]) : null,
                    'between'  => (function () use ($value, $arg, $label) {
                        [$lo, $hi] = explode(',', $arg);
                        return (!is_numeric($value) || $value < $lo || $value > $hi)
                            ? __('validation.between', ['label' => $label, 'lo' => $lo, 'hi' => $hi]) : null;
                    })(),
                    'date'     => (function () use ($value, $label) {
                        $d = \DateTime::createFromFormat('Y-m-d', $value);
                        if (!$d || $d->format('Y-m-d') !== $value) return __('validation.date', ['label' => $label]);
                        if ($d > new \DateTime()) return __('validation.future', ['label' => $label]);
                        return null;
                    })(),
                    'phone'    => !preg_match('/^\+?[0-9 ]{9,15}$/', $value) ? __('validation.phone', ['label' => $label]) : null,
                    'regex'    => !preg_match($arg, $value) ? __('validation.regex', ['label' => $label]) : null,
                    default    => null,
                };

                if ($message) {
                    $this->errors[$field] = $message;
                    break; // one error per field
                }
            }
        }
        return empty($this->errors);
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
