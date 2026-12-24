<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Lightweight validation service.
 */
class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    public function required(string ...$fields): self
    {
        foreach ($fields as $field) {
            if (!isset($this->data[$field]) || trim((string) $this->data[$field]) === '') {
                $this->errors[$field] = ucwords(str_replace('_', ' ', $field)) . ' is required.';
            }
        }
        return $this;
    }

    public function email(string $field): self
    {
        if (!empty($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'A valid email address is required.';
        }
        return $this;
    }

    public function phone(string $field): self
    {
        if (!empty($this->data[$field]) && !preg_match('/^[+0-9()\-\s]{7,20}$/', (string) $this->data[$field])) {
            $this->errors[$field] = 'A valid phone number is required.';
        }
        return $this;
    }

    public function numeric(string $field, ?float $min = null, ?float $max = null): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            if (!is_numeric($this->data[$field])) {
                $this->errors[$field] = ucwords(str_replace('_', ' ', $field)) . ' must be a number.';
            } elseif ($min !== null && (float) $this->data[$field] < $min) {
                $this->errors[$field] = ucwords(str_replace('_', ' ', $field)) . ' must be at least ' . $min . '.';
            } elseif ($max !== null && (float) $this->data[$field] > $max) {
                $this->errors[$field] = ucwords(str_replace('_', ' ', $field)) . ' must not exceed ' . $max . '.';
            }
        }
        return $this;
    }

    public function int(string $field): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '' && filter_var($this->data[$field], FILTER_VALIDATE_INT) === false) {
            $this->errors[$field] = ucwords(str_replace('_', ' ', $field)) . ' must be a whole number.';
        }
        return $this;
    }

    public function date(string $field): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', (string) $this->data[$field]);
            if (!$d || $d->format('Y-m-d') !== $this->data[$field]) {
                $this->errors[$field] = 'Please provide a valid date (YYYY-MM-DD).';
            }
        }
        return $this;
    }

    public function time(string $field): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', (string) $this->data[$field])) {
            $this->errors[$field] = 'Please provide a valid time (HH:MM).';
        }
        return $this;
    }

    public function enum(string $field, array $allowed): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !in_array($this->data[$field], $allowed, true)) {
            $this->errors[$field] = 'Invalid value selected for ' . ucwords(str_replace('_', ' ', $field)) . '.';
        }
        return $this;
    }

    public function minLength(string $field, int $min): self
    {
        if (isset($this->data[$field]) && mb_strlen((string) $this->data[$field]) < $min) {
            $this->errors[$field] = ucwords(str_replace('_', ' ', $field)) . ' must be at least ' . $min . ' characters.';
        }
        return $this;
    }

    public function maxLength(int $max, string ...$fields): self
    {
        foreach ($fields as $field) {
            if (mb_strlen(trim((string) ($this->data[$field] ?? ''))) > $max) {
                $this->errors[$field] = ucwords(str_replace('_', ' ', $field)) . ' must not exceed ' . $max . ' characters.';
            }
        }
        return $this;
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