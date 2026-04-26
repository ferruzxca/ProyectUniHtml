<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $rulesArray = is_array($fieldRules) ? $fieldRules : explode('|', (string) $fieldRules);

            foreach ($rulesArray as $rule) {
                $rule = trim((string) $rule);
                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);

                if ($name === 'required' && ($value === null || $value === '' || (is_array($value) && $value === []))) {
                    $errors[$field][] = 'El campo es obligatorio.';
                }

                if ($name === 'email' && $value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = 'Debes escribir un correo válido.';
                }

                if ($name === 'min' && is_string($value) && mb_strlen($value) < (int) $parameter) {
                    $errors[$field][] = 'Debe tener al menos ' . (int) $parameter . ' caracteres.';
                }

                if ($name === 'max' && is_string($value) && mb_strlen($value) > (int) $parameter) {
                    $errors[$field][] = 'No debe superar ' . (int) $parameter . ' caracteres.';
                }

                if ($name === 'integer' && $value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $errors[$field][] = 'Debes escribir un número entero.';
                }

                if ($name === 'url' && $value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $errors[$field][] = 'Debes escribir una URL válida.';
                }

                if ($name === 'same' && $value !== ($data[$parameter] ?? null)) {
                    $errors[$field][] = 'Los campos no coinciden.';
                }
            }
        }

        return $errors;
    }
}

