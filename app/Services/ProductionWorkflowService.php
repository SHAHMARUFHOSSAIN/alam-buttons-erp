<?php

namespace App\Services;

class ProductionWorkflowService
{
    /**
     * @return array<int, array{code: string, name: string, stage: string}>
     */
    public function flowFor(string $buttonType): array
    {
        return match ($buttonType) {
            'polyester_rod' => $this->lines([
                ['LAB_FORMULATION', 'Lab Formulation', 'STAGE_PM'],
                ['ROD_CASTING', 'Rod Casting', 'STAGE_PM'],
                ['ROD_SLICING', 'Rod Slicing', 'STAGE_PM'],
                ['TURNING', 'Turning & Rim Shaping', 'STAGE_DESIGN'],
                ['DRILLING', 'Hole Drilling', 'STAGE_DESIGN'],
                ['LASER_ENGRAVING', 'Laser Engraving', 'STAGE_DESIGN'],
                ['BARREL_POLISHING', 'Barrel Polishing', 'STAGE_DESIGN'],
                ['QC_INSPECTION', 'Final QC Inspection', 'STAGE_QC_PACKING'],
                ['PACKING', 'Polybag & Carton Packing', 'STAGE_QC_PACKING'],
            ]),
            'zinc_alloy' => $this->lines([
                ['DIE_CASTING', 'Die Casting', 'STAGE_PM'],
                ['TUMBLING', 'Tumbling', 'STAGE_PM'],
                ['TRIMMING', 'Trimming', 'STAGE_DESIGN'],
                ['DRILLING', 'Hole Drilling', 'STAGE_DESIGN'],
                ['PLATING', 'Plating & Finishing', 'STAGE_DESIGN'],
                ['QC_INSPECTION', 'Final QC Inspection', 'STAGE_QC_PACKING'],
                ['PACKING', 'Polybag & Carton Packing', 'STAGE_QC_PACKING'],
            ]),
            'horn', 'shell' => $this->lines([
                ['CUTTING', 'Blank Cutting', 'STAGE_PM'],
                ['BLANKING', 'Blanking', 'STAGE_PM'],
                ['TUMBLING', 'Tumbling', 'STAGE_DESIGN'],
                ['DRILLING', 'Hole Drilling', 'STAGE_DESIGN'],
                ['POLISHING', 'Polishing', 'STAGE_DESIGN'],
                ['QC_INSPECTION', 'Final QC Inspection', 'STAGE_QC_PACKING'],
                ['PACKING', 'Polybag & Carton Packing', 'STAGE_QC_PACKING'],
            ]),
            default => $this->lines([
                ['LAB_FORMULATION', 'Lab Formulation', 'STAGE_PM'],
                ['SHEET_CASTING', 'Sheet Casting', 'STAGE_PM'],
                ['SHEET_PUNCHING', 'Sheet Punching', 'STAGE_PM'],
                ['TURNING', 'Turning & Rim Shaping', 'STAGE_DESIGN'],
                ['DRILLING', 'Hole Drilling', 'STAGE_DESIGN'],
                ['LASER_ENGRAVING', 'Laser Engraving', 'STAGE_DESIGN'],
                ['BARREL_POLISHING', 'Barrel Polishing', 'STAGE_DESIGN'],
                ['QC_INSPECTION', 'Final QC Inspection', 'STAGE_QC_PACKING'],
                ['PACKING', 'Polybag & Carton Packing', 'STAGE_QC_PACKING'],
            ]),
        };
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $rows
     * @return array<int, array{code: string, name: string, stage: string}>
     */
    private function lines(array $rows): array
    {
        return array_map(fn (array $row) => [
            'code' => $row[0],
            'name' => $row[1],
            'stage' => $row[2],
        ], $rows);
    }

    public function stageForCode(string $code): string
    {
        foreach (['polyester_sheet', 'polyester_rod', 'zinc_alloy', 'horn', 'shell'] as $type) {
            foreach ($this->flowFor($type) as $operation) {
                if ($operation['code'] === $code) {
                    return $operation['stage'];
                }
            }
        }

        return 'STAGE_PM';
    }
}
