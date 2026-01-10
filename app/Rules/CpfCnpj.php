<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class CpfCnpj implements Rule
{
    private const CPF_LENGTH = 11;

    private const CNPJ_LENGTH = 14;

    private const MODULO_DIVISOR = 11;

    private const MIN_DIGIT_VALUE = 2;

    private const CPF_VALIDATION_START = 9;

    private const CPF_VALIDATION_END = 11;

    private const CNPJ_FIRST_DIGIT_POSITION = 12;

    private const CNPJ_SECOND_DIGIT_POSITION = 13;

    private const CNPJ_FIRST_WEIGHT_COUNT = 12;

    private const CNPJ_SECOND_WEIGHT_COUNT = 13;

    public function passes($attribute, $value): bool
    {
        $value = preg_replace('/[^0-9]/', '', $value);

        if (strlen($value) === self::CPF_LENGTH) {
            return $this->validateCpf($value);
        }

        if (strlen($value) === self::CNPJ_LENGTH) {
            return $this->validateCnpj($value);
        }

        return false;
    }

    public function message(): string
    {
        return 'O campo :attribute deve ser um CPF ou CNPJ válido.';
    }

    private function validateCpf(string $cpf): bool
    {
        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }

        for ($t = self::CPF_VALIDATION_START; $t < self::CPF_VALIDATION_END; $t++) {
            for ($d = 0, $c = 0; $c < $t; $c++) {
                $d += (int) $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % self::MODULO_DIVISOR) % 10;
            if ((int) $cpf[$c] !== $d) {
                return false;
            }
        }

        return true;
    }

    private function validateCnpj(string $cnpj): bool
    {
        if (preg_match('/(\d)\1{13}/', $cnpj)) {
            return false;
        }

        $length = strlen($cnpj);
        if ($length !== self::CNPJ_LENGTH) {
            return false;
        }

        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $sum = 0;
        for ($i = 0; $i < self::CNPJ_FIRST_WEIGHT_COUNT; $i++) {
            $sum += (int) $cnpj[$i] * $weights1[$i];
        }

        $digit1 = $sum % self::MODULO_DIVISOR;
        $digit1 = $digit1 < self::MIN_DIGIT_VALUE ? 0 : self::MODULO_DIVISOR - $digit1;

        if ((int) $cnpj[self::CNPJ_FIRST_DIGIT_POSITION] !== $digit1) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < self::CNPJ_SECOND_WEIGHT_COUNT; $i++) {
            $sum += (int) $cnpj[$i] * $weights2[$i];
        }

        $digit2 = $sum % self::MODULO_DIVISOR;
        $digit2 = $digit2 < self::MIN_DIGIT_VALUE ? 0 : self::MODULO_DIVISOR - $digit2;

        return (int) $cnpj[self::CNPJ_SECOND_DIGIT_POSITION] === $digit2;
    }
}
