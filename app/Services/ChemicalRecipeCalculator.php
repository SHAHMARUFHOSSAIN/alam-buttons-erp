<?php

namespace App\Services;

class ChemicalRecipeCalculator
{
    /**
     * Ingredient percentage is expressed as % of the base resin weight.
     *
     * @return array{styrene_kg: float, cobalt_kg: float, mekp_kg: float, pearl_kg: float, pigment_kg: float, total_kg: float}
     */
    public function calculate(
        float $resinKg,
        float $styrenePct = 8.0,
        float $cobaltPct = 0.3,
        float $mekpPct = 1.5,
        float $pearlPct = 0.0,
        float $pigmentPct = 1.0,
    ): array {
        $styrene = round($resinKg * $styrenePct / 100, 3);
        $cobalt = round($resinKg * $cobaltPct / 100, 3);
        $mekp = round($resinKg * $mekpPct / 100, 3);
        $pearl = round($resinKg * $pearlPct / 100, 3);
        $pigment = round($resinKg * $pigmentPct / 100, 3);

        return [
            'styrene_kg' => $styrene,
            'cobalt_kg' => $cobalt,
            'mekp_kg' => $mekp,
            'pearl_kg' => $pearl,
            'pigment_kg' => $pigment,
            'total_kg' => round($resinKg + $styrene + $cobalt + $mekp + $pearl + $pigment, 3),
        ];
    }

    /**
     * @return array<string, string> field => error message
     */
    public function validate(
        float $styrenePct,
        float $cobaltPct,
        float $mekpPct,
        float $pearlPct,
        float $pigmentPct,
    ): array {
        $errors = [];

        if ($styrenePct < 5 || $styrenePct > 10) {
            $errors['styrene_pct'] = 'Styrene must be between 5% and 10% of resin.';
        }
        if ($cobaltPct < 0.2 || $cobaltPct > 0.5) {
            $errors['cobalt_pct'] = 'Cobalt octoate must be between 0.2% and 0.5%.';
        }
        if ($mekpPct < 1.0 || $mekpPct > 2.0) {
            $errors['mekp_pct'] = 'MEKP catalyst must be between 1.0% and 2.0%.';
        }
        if ($pearlPct < 0 || $pearlPct > 4) {
            $errors['pearl_pct'] = 'Pearl powder must be between 0% and 4%.';
        }
        if ($pigmentPct < 0.5 || $pigmentPct > 3.0) {
            $errors['pigment_pct'] = 'Color pigment must be between 0.5% and 3.0%.';
        }

        return $errors;
    }
}
