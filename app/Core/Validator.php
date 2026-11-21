<?php

declare(strict_types=1);

/**
 * Reusable server-side input validator.
 * Returns field-level error messages without exposing system internals.
 */
class Validator
{
    /** @var array<string, string> */
    private $errors = [];

    /**
     * Validate a value against a list of rules.
     *
     * Supported rules:
     * - required
     * - email
     * - min:N
     * - max:N
     * - in:val1,val2,...
     */
    public function validateField(string $field, string $label, string $value, array $rules): void
    {
        $trimmed = trim($value);

        foreach ($rules as $rule) {
            if ($rule === 'required' && $trimmed === '') {
                $this->errors[$field] = "{$label} is required.";
                return;
            }

            if ($trimmed === '') {
                continue;
            }

            if ($rule === 'email' && !filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = "{$label} must be a valid email address.";
                return;
            }

            if (strpos($rule, 'min:') === 0) {
                $min = (int) substr($rule, 4);
                if (mb_strlen($trimmed) < $min) {
                    $this->errors[$field] = "{$label} must be at least {$min} characters.";
                    return;
                }
            }

            if (strpos($rule, 'max:') === 0) {
                $max = (int) substr($rule, 4);
                if (mb_strlen($trimmed) > $max) {
                    $this->errors[$field] = "{$label} must not exceed {$max} characters.";
                    return;
                }
            }

            if (strpos($rule, 'in:') === 0) {
                $allowed = explode(',', substr($rule, 3));
                if (!in_array($trimmed, $allowed, true)) {
                    $this->errors[$field] = "Please select a valid {$label}.";
                    return;
                }
            }
        }
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}

