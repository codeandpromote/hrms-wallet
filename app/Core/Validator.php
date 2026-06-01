<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(string $field, string $label): self
    {
        $v = trim((string) ($this->data[$field] ?? ''));
        if ($v === '') $this->errors[$field] = "{$label} is required.";
        return $this;
    }

    public function email(string $field, string $label): self
    {
        if (!isset($this->errors[$field])) {
            $v = trim((string) ($this->data[$field] ?? ''));
            if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = "{$label} must be a valid email.";
            }
        }
        return $this;
    }

    public function minLength(string $field, string $label, int $min): self
    {
        if (!isset($this->errors[$field])) {
            $v = (string) ($this->data[$field] ?? '');
            if ($v !== '' && mb_strlen($v) < $min) {
                $this->errors[$field] = "{$label} must be at least {$min} characters.";
            }
        }
        return $this;
    }

    public function maxLength(string $field, string $label, int $max): self
    {
        if (!isset($this->errors[$field])) {
            $v = (string) ($this->data[$field] ?? '');
            if (mb_strlen($v) > $max) {
                $this->errors[$field] = "{$label} must be {$max} characters or fewer.";
            }
        }
        return $this;
    }

    public function in(string $field, string $label, array $allowed): self
    {
        if (!isset($this->errors[$field])) {
            $v = (string) ($this->data[$field] ?? '');
            if ($v !== '' && !in_array($v, $allowed, true)) {
                $this->errors[$field] = "{$label} is invalid.";
            }
        }
        return $this;
    }

    public function moneyAmount(string $field, string $label, string $min = '0.01', string $max = '9999999999.99'): self
    {
        if (!isset($this->errors[$field])) {
            $v = trim((string) ($this->data[$field] ?? ''));
            if ($v === '' || !preg_match('/^\d{1,12}(\.\d{1,4})?$/', $v)) {
                $this->errors[$field] = "{$label} must be a valid amount (e.g. 100.00).";
            } elseif (bccomp($v, $min, 4) < 0 || bccomp($v, $max, 4) > 0) {
                $this->errors[$field] = "{$label} must be between {$min} and {$max}.";
            }
        }
        return $this;
    }

    public function matches(string $field, string $otherField, string $label): self
    {
        if (!isset($this->errors[$field])) {
            $a = (string) ($this->data[$field] ?? '');
            $b = (string) ($this->data[$otherField] ?? '');
            if ($a !== $b) $this->errors[$field] = "{$label} does not match.";
        }
        return $this;
    }

    public function fails(): bool { return !empty($this->errors); }
    public function passes(): bool { return empty($this->errors); }
    public function errors(): array { return $this->errors; }

    public function flashErrorsAndOld(): void
    {
        $_SESSION['_errors'] = $this->errors;
        $_SESSION['_old']    = $this->data;
    }
}
