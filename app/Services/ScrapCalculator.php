<?php

namespace App\Services;

class ScrapCalculator
{
    public function wastagePercentage(float $inputKg, float $netGoodOutputKg): float
    {
        if ($inputKg <= 0) {
            return 0.0;
        }

        return round((($inputKg - $netGoodOutputKg) / $inputKg) * 100, 2);
    }

    public function lossPercentage(int $inputPieces, int $goodOutputPieces): float
    {
        if ($inputPieces <= 0) {
            return 0.0;
        }

        return round((($inputPieces - $goodOutputPieces) / $inputPieces) * 100, 2);
    }

    /**
     * @return array{defect_pieces: int, scrap_pieces: int, good_pieces: int, loss_pct: float}
     */
    public function reconcile(int $inputPieces, int $goodPieces, int $defectPieces): array
    {
        $scrap = max(0, $inputPieces - $goodPieces - $defectPieces);

        return [
            'defect_pieces' => $defectPieces,
            'scrap_pieces' => $scrap,
            'good_pieces' => $goodPieces,
            'loss_pct' => $this->lossPercentage($inputPieces, $goodPieces),
        ];
    }

    public function stageLossBenchmark(string $stage): array
    {
        return match ($stage) {
            'skeleton' => [35.0, 45.0],
            'turning_shavings', 'drill_chips' => [10.0, 15.0],
            'polishing_loss' => [2.0, 5.0],
            default => [0.0, 100.0],
        };
    }

    public function isWithinBenchmark(string $stage, float $actualPct): bool
    {
        [$min, $max] = $this->stageLossBenchmark($stage);

        return $actualPct >= $min && $actualPct <= $max;
    }
}
