<?php
namespace Helpers;

use Types\ValueType;

class ValidationHelper
{
    public static function validateFields(array $rules, array $input): array {
        $out = [];
        foreach ($rules as $field => $type) {
            if (!array_key_exists($field, $input)) {
                throw new \InvalidArgumentException("Missing required field: {$field}");
            }
            $value = $input[$field];

            $validatedValue = match ($type) {
                ValueType::STRING => is_string($value) ? trim($value) :
                    throw new \InvalidArgumentException("The provided value is not a valid string."),
                ValueType::INT    => filter_var($value, FILTER_VALIDATE_INT) !== false ? (int)$value :
                    throw new \InvalidArgumentException("The provided value is not a valid integer."),
                ValueType::FLOAT  => filter_var($value, FILTER_VALIDATE_FLOAT) !== false ? (float)$value :
                    throw new \InvalidArgumentException("The provided value is not a valid float."),
                ValueType::DATE   => self::validateDate($value),
                ValueType::EMAIL  => filter_var($value, FILTER_VALIDATE_EMAIL) ? $value :
                    throw new \InvalidArgumentException("The provided value is not a valid email address."),
                ValueType::PASSWORD =>
                    is_string($value) &&
                    strlen($value) >= 8 &&
                    preg_match('/[A-Z]/', $value) &&
                    preg_match('/[a-z]/', $value) &&
                    preg_match('/\d/', $value) &&
                    preg_match('/[\W_]/', $value)
                        ? $value
                        : throw new \InvalidArgumentException("The provided value is not a valid password."),
                default => throw new \InvalidArgumentException("Invalid type for field: {$field}"),
            };

            $out[$field] = $validatedValue;
        }
        return $out;
    }

    private static function validateDate($value): string {
        if (!is_string($value)) throw new \InvalidArgumentException("The provided value is not a valid date.");
        $ts = strtotime($value);
        if ($ts === false) throw new \InvalidArgumentException("The provided value is not a valid date.");
        return date('Y-m-d', $ts);
    }
}

