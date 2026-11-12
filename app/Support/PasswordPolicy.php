<?php

namespace App\Support;

class PasswordPolicy
{
    public const MESSAGE = 'Your password must contain at least one uppercase letter, one number, and one symbol.';

    public static function rules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable', 'string', 'min:8', 'max:255', 'confirmed',
            self::inputRule(),
            'regex:/\p{Lu}/u', 'regex:/\p{N}/u', 'regex:/[^\p{L}\p{N}\s]/u',
        ];
    }
    public static function inputRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_string($value) && config('hashing.driver', 'bcrypt') === 'bcrypt' && strlen($value) > 72) {
                $fail('This password is too long. Use fewer characters, especially if it includes accented letters or emojis.');
            }
            if (is_string($value) && str_contains($value, "\0")) {
                $fail('The password must not contain null characters.');
            }
        };
    }
}
