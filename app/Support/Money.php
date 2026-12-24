<?php

namespace App\Support;

/**
 * Exact decimal-safe monetary helper using BCMath (with integer-paise fallback).
 *
 * Rounding strategy: HALF_UP to 2 decimal places (INR ₹, paise precision).
 * Intermediate calculations use scale 6 before rounding final values to scale 2.
 */
final class Money
{
    public const SCALE = 2;
    public const CALC_SCALE = 6;

    public static function hasBcMath(): bool
    {
        return function_exists('bcadd');
    }

    public static function normalize($value, int $scale = self::CALC_SCALE): string
    {
        if ($value === null || $value === '') {
            return self::zero($scale);
        }

        $str = trim((string) $value);
        if (! is_numeric($str)) {
            return self::zero($scale);
        }

        if (self::hasBcMath()) {
            return bcadd($str, '0', $scale);
        }

        return number_format((float) $str, $scale, '.', '');
    }

    public static function zero(int $scale = self::SCALE): string
    {
        return number_format(0, $scale, '.', '');
    }

    public static function add($a, $b, int $scale = self::CALC_SCALE): string
    {
        $left = self::normalize($a, $scale);
        $right = self::normalize($b, $scale);

        if (self::hasBcMath()) {
            return bcadd($left, $right, $scale);
        }

        return number_format((float) $left + (float) $right, $scale, '.', '');
    }

    public static function sub($a, $b, int $scale = self::CALC_SCALE): string
    {
        $left = self::normalize($a, $scale);
        $right = self::normalize($b, $scale);

        if (self::hasBcMath()) {
            return bcsub($left, $right, $scale);
        }

        return number_format((float) $left - (float) $right, $scale, '.', '');
    }

    public static function mul($a, $b, int $scale = self::CALC_SCALE): string
    {
        $left = self::normalize($a, $scale);
        $right = self::normalize($b, $scale);

        if (self::hasBcMath()) {
            return bcmul($left, $right, $scale);
        }

        return number_format((float) $left * (float) $right, $scale, '.', '');
    }

    public static function div($a, $b, int $scale = self::CALC_SCALE): string
    {
        $left = self::normalize($a, $scale);
        $right = self::normalize($b, $scale);

        if (self::compare($right, '0', $scale) === 0) {
            return self::zero($scale);
        }

        if (self::hasBcMath()) {
            return bcdiv($left, $right, $scale);
        }

        return number_format((float) $left / (float) $right, $scale, '.', '');
    }

    public static function compare($a, $b, int $scale = self::CALC_SCALE): int
    {
        $left = self::normalize($a, $scale);
        $right = self::normalize($b, $scale);

        if (self::hasBcMath()) {
            return bccomp($left, $right, $scale);
        }

        return ((float) $left <=> (float) $right);
    }

    /**
     * Rounds a decimal value using HALF_UP (e.g., 10.005 -> 10.01, -10.005 -> -10.01).
     */
    public static function round($value, int $scale = self::SCALE): string
    {
        if (! self::hasBcMath()) {
            return number_format(round((float) $value, $scale, PHP_ROUND_HALF_UP), $scale, '.', '');
        }

        $str = trim((string) $value);
        if (! is_numeric($str)) {
            return self::zero($scale);
        }

        $isNegative = str_starts_with($str, '-');
        $abs = $isNegative ? substr($str, 1) : $str;
        $bump = '0.' . str_repeat('0', $scale) . '5';
        $rounded = bcadd($abs, $bump, $scale);

        if ($isNegative && bccomp($rounded, '0', $scale) !== 0) {
            return '-' . $rounded;
        }

        return $rounded;
    }

    public static function format($value): string
    {
        return self::round($value, self::SCALE);
    }
}
