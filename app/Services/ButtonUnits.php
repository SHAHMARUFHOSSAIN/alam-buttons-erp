<?php

namespace App\Services;

class ButtonUnits
{
    public const GG_TO_PIECES = 1728;

    public const GROSS_TO_PIECES = 144;

    public const DOZEN_TO_PIECES = 12;

    public const LIGNE_TO_MM = 0.635;

    public static function ggToPieces(float $gg): int
    {
        return (int) round($gg * self::GG_TO_PIECES);
    }

    public static function piecesToGg(int $pieces): float
    {
        return round($pieces / self::GG_TO_PIECES, 4);
    }

    public static function ggToGross(float $gg): float
    {
        return round($gg * 12, 2);
    }

    public static function grossToPieces(float $gross): int
    {
        return (int) round($gross * self::GROSS_TO_PIECES);
    }

    public static function piecesToGross(int $pieces): float
    {
        return round($pieces / self::GROSS_TO_PIECES, 2);
    }

    public static function piecesToDozen(int $pieces): float
    {
        return round($pieces / self::DOZEN_TO_PIECES, 2);
    }

    public static function ligneToMm(float $ligne): float
    {
        return round($ligne * self::LIGNE_TO_MM, 2);
    }

    public static function mmToLigne(float $mm): float
    {
        return round($mm / self::LIGNE_TO_MM, 2);
    }

    public static function ligneToInch(float $ligne): float
    {
        return round($ligne / 40, 4);
    }

    /**
     * @return array{gg: float, gross: float, dozen: float, pieces: int}
     */
    public static function breakdown(float $gg): array
    {
        return [
            'gg' => round($gg, 4),
            'gross' => self::ggToGross($gg),
            'dozen' => round($gg * 144, 2),
            'pieces' => self::ggToPieces($gg),
        ];
    }
}
