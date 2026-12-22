<?php
declare(strict_types=1);

namespace Core;

final class Validator
{
    private array $errors = [];

    public static function make(array $data, array $rules): self
    {
        $v = new self();
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $v->apply($field, $value, $name, $arg);
                if ($v->has($field) && in_array($name, ['required'], true)) {
                    break;
                }
            }
        }
        return $v;
    }

    private function apply(string $field, $value, string $rule, ?string $arg): void
    {
        $label = ucfirst(str_replace('_', ' ', $field));
        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && count($value) === 0)) {
                    $this->add($field, $label . ' is required.');
                }
                break;
            case 'email':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->add($field, 'A valid email address is required.');
                }
                break;
            case 'min':
                if (is_string($value) && mb_strlen($value) < (int) $arg) {
                    $this->add($field, $label . ' must be at least ' . $arg . ' characters.');
                }
                break;
            case 'max':
                if (is_string($value) && mb_strlen($value) > (int) $arg) {
                    $this->add($field, $label . ' may not exceed ' . $arg . ' characters.');
                }
                break;
            case 'numeric':
                if ($value !== '' && $value !== null && !is_numeric($value)) {
                    $this->add($field, $label . ' must be a number.');
                }
                break;
            case 'int':
                if ($value !== '' && $value !== null && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->add($field, $label . ' must be an integer.');
                }
                break;
            case 'in':
                $allowed = explode(',', (string) $arg);
                if ($value !== null && $value !== '' && !in_array((string) $value, $allowed, true)) {
                    $this->add($field, $label . ' value is not allowed.');
                }
                break;
            case 'alpha_dash':
                if (is_string($value) && $value !== '' && !preg_match('/^[A-Za-z0-9_\- ]+$/', $value)) {
                    $this->add($field, $label . ' contains unsupported characters.');
                }
                break;
            case 'same':
                if (($data[$field] ?? null) !== ($data[$arg] ?? null)) {
                    $this->add($field, 'Confirmation does not match.');
                }
                break;
            case 'bool':
                if ($value !== null && !in_array($value, ['0', '1', 0, 1, true, false, 'on', 'off'], true)) {
                    $this->add($field, $label . ' must be yes or no.');
                }
                break;
        }
    }

    private function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function has(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }
}
