<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value))) {
            $this->errors[$field] = "{$label} is required.";
        }
        return $this;
    }

    public function email(string $field, string $value, string $label = 'Email'): self
    {
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "{$label} must be a valid email address.";
        }
        return $this;
    }

    public function minLength(string $field, string $value, int $min, string $label): self
    {
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->errors[$field] = "{$label} must be at least {$min} characters.";
        }
        return $this;
    }

    public function maxLength(string $field, string $value, int $max, string $label): self
    {
        if (mb_strlen($value) > $max) {
            $this->errors[$field] = "{$label} cannot exceed {$max} characters.";
        }
        return $this;
    }

    public function inArray(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "{$label} has an invalid selection.";
        }
        return $this;
    }

    public function decimal(string $field, mixed $value, string $label, float $min = 0.0, bool $allowZero = true): self
    {
        if (!is_numeric($value)) {
            $this->errors[$field] = "{$label} must be a valid number.";
            return $this;
        }
        $num = (float) $value;
        if ($allowZero ? ($num < $min) : ($num <= $min)) {
            $cmp = $allowZero ? "at least {$min}" : "greater than {$min}";
            $this->errors[$field] = "{$label} must be {$cmp}.";
        }
        return $this;
    }

    public function integer(string $field, mixed $value, string $label, int $min = 0): self
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $min) {
            $this->errors[$field] = "{$label} must be a whole number of at least {$min}.";
        }
        return $this;
    }

    public function gstNumber(string $field, string $value, string $label = 'GST Number'): self
    {
        $clean = strtoupper(trim($value));
        if (strlen($clean) !== 15 || !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $clean)) {
            $this->errors[$field] = "{$label} must be a valid 15-character Indian GSTIN (e.g., 27AABCU9603R1ZM).";
        }
        return $this;
    }

    public function phone(string $field, string $value, string $label = 'Phone'): self
    {
        $clean = preg_replace('/[\s\-\+]/', '', trim($value));
        if ($clean === '' || !preg_match('/^[0-9]{10,13}$/', $clean)) {
            $this->errors[$field] = "{$label} must contain 10 to 13 digits.";
        }
        return $this;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        return empty($this->errors) ? '' : (string) reset($this->errors);
    }
}
