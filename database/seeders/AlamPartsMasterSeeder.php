<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SparePart;
use App\Models\MonthlyPartsStatement;
use App\Models\MonthlyPartsStatementItem;
use App\Models\User;
use Illuminate\Support\Str;

class AlamPartsMasterSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::first();
        $creatorId = $creator?->id;

        $sections = [
            'Spare Parts Items (Button)' => [
                ['sl' => 1, 'name' => 'Tool Bit 10 mm', 'prvs' => 6, 'in' => 35, 'used' => 18, 'bal' => 23],
                ['sl' => 2, 'name' => 'Tool Bit 13 mm', 'prvs' => 27, 'in' => 15, 'used' => 14, 'bal' => 28],
                ['sl' => 3, 'name' => 'Tool Bit 17 mm', 'prvs' => 31, 'in' => 0, 'used' => 0, 'bal' => 31],
                ['sl' => 4, 'name' => 'Tool Bit 20 mm', 'prvs' => 70, 'in' => 0, 'used' => 0, 'bal' => 70],
                ['sl' => 5, 'name' => 'Needle- 1.6', 'prvs' => 77, 'in' => 0, 'used' => 22, 'bal' => 55],
                ['sl' => 6, 'name' => 'Needle-1.8', 'prvs' => 90, 'in' => 0, 'used' => 40, 'bal' => 50],
                ['sl' => 7, 'name' => 'Needle-2.0', 'prvs' => 22, 'in' => 0, 'used' => 0, 'bal' => 22],
                ['sl' => 8, 'name' => 'Needle-2.1', 'prvs' => 114, 'in' => 0, 'used' => 35, 'bal' => 79],
                ['sl' => 9, 'name' => 'Needle-2.3', 'prvs' => 45, 'in' => 0, 'used' => 0, 'bal' => 45],
                ['sl' => 10, 'name' => 'Needle-2.9', 'prvs' => 29, 'in' => 0, 'used' => 0, 'bal' => 29],
                ['sl' => 11, 'name' => 'Needle-3.2', 'prvs' => 9, 'in' => 0, 'used' => 0, 'bal' => 9],
                ['sl' => 12, 'name' => 'Needle Bush-1.6', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 13, 'name' => 'Needle Bush-1.8', 'prvs' => 1, 'in' => 0, 'used' => 0, 'bal' => 1],
                ['sl' => 14, 'name' => 'Needle Bush-2.0', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 15, 'name' => 'Needle Bush-2.1', 'prvs' => 3, 'in' => 0, 'used' => 0, 'bal' => 3],
                ['sl' => 16, 'name' => 'Needle Bush-2.3', 'prvs' => 3, 'in' => 0, 'used' => 0, 'bal' => 3],
                ['sl' => 17, 'name' => 'Needle Stick - 1.6', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 18, 'name' => 'Needle Stick- 1.8', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 19, 'name' => 'Needle Stick - 2.0', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 20, 'name' => 'Needle Stick - 2.1', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 21, 'name' => 'Needle Pully', 'prvs' => 18, 'in' => 0, 'used' => 0, 'bal' => 18],
                ['sl' => 22, 'name' => 'Collect 14 L', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 23, 'name' => 'Collect 16 L', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 24, 'name' => 'Collect 17 L', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 25, 'name' => 'Collect 18 L', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 26, 'name' => 'Collect 20 L', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 27, 'name' => 'Collect 22 L', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 28, 'name' => 'Collect 24 L', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 29, 'name' => 'Collect 28 L', 'prvs' => 16, 'in' => 0, 'used' => 0, 'bal' => 16],
                ['sl' => 30, 'name' => 'Collect 30 L', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 31, 'name' => 'Collect 32 L', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 32, 'name' => 'Wheel- D-30', 'prvs' => 3, 'in' => 0, 'used' => 2, 'bal' => 1],
                ['sl' => 33, 'name' => 'Wheel- D- 80', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 34, 'name' => 'Wheel- D-75', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 35, 'name' => 'Wheel- Small-Red-Black', 'prvs' => 10, 'in' => 0, 'used' => 0, 'bal' => 10],
                ['sl' => 36, 'name' => 'Allen Bolt 5 mm', 'prvs' => 40, 'in' => 0, 'used' => 40, 'bal' => 0],
                ['sl' => 37, 'name' => 'Allen Cot 3mm', 'prvs' => 54, 'in' => 0, 'used' => 50, 'bal' => 4],
                ['sl' => 38, 'name' => '5 mm Nat', 'prvs' => 20, 'in' => 0, 'used' => 10, 'bal' => 10],
                ['sl' => 39, 'name' => 'Ejector Pin Small', 'prvs' => 70, 'in' => 0, 'used' => 16, 'bal' => 54],
                ['sl' => 40, 'name' => 'Ejector Pin Big', 'prvs' => 52, 'in' => 0, 'used' => 8, 'bal' => 44],
                ['sl' => 41, 'name' => 'Ejector Pin Jussi', 'prvs' => 20, 'in' => 0, 'used' => 5, 'bal' => 15],
                ['sl' => 42, 'name' => 'Spring Chuite', 'prvs' => 29, 'in' => 0, 'used' => 6, 'bal' => 23],
                ['sl' => 43, 'name' => 'Contact Cleaner', 'prvs' => 2, 'in' => 0, 'used' => 0, 'bal' => 2],
                ['sl' => 44, 'name' => 'WD 40', 'prvs' => 1, 'in' => 0, 'used' => 0, 'bal' => 1],
                ['sl' => 45, 'name' => 'Hoper Plate', 'prvs' => 4, 'in' => 0, 'used' => 0, 'bal' => 4],
                ['sl' => 46, 'name' => 'E Paper- 120', 'prvs' => 4, 'in' => 4, 'used' => 7, 'bal' => 1],
                ['sl' => 47, 'name' => 'E Paper- 400', 'prvs' => 4, 'in' => 0, 'used' => 2, 'bal' => 2],
                ['sl' => 48, 'name' => 'E Paper- 600', 'prvs' => 6, 'in' => 10, 'used' => 8, 'bal' => 8],
                ['sl' => 49, 'name' => 'E Paper- 800', 'prvs' => 7, 'in' => 10, 'used' => 8, 'bal' => 9],
                ['sl' => 50, 'name' => 'E Paper- 1000', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 51, 'name' => 'E Paper- 1200', 'prvs' => 0, 'in' => 10, 'used' => 2, 'bal' => 8],
                ['sl' => 52, 'name' => 'E Paper- 1500', 'prvs' => 5, 'in' => 10, 'used' => 9, 'bal' => 6],
                ['sl' => 53, 'name' => 'E Paper- 2000', 'prvs' => 3, 'in' => 10, 'used' => 7, 'bal' => 6],
                ['sl' => 54, 'name' => 'Unit Connector Bush', 'prvs' => 17, 'in' => 0, 'used' => 2, 'bal' => 15],
                ['sl' => 55, 'name' => 'Liber Connecting Bush', 'prvs' => 30, 'in' => 0, 'used' => 4, 'bal' => 26],
                ['sl' => 56, 'name' => 'Shaft Rod', 'prvs' => 17, 'in' => 0, 'used' => 2, 'bal' => 15],
                ['sl' => 57, 'name' => 'L Key', 'prvs' => 1, 'in' => 0, 'used' => 0, 'bal' => 1],
                ['sl' => 58, 'name' => 'Verniar Digital', 'prvs' => 1, 'in' => 0, 'used' => 0, 'bal' => 1],
                ['sl' => 59, 'name' => 'Verniar Analog', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 60, 'name' => 'Curi', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 61, 'name' => 'Round Rod', 'prvs' => 30, 'in' => 0, 'used' => 0, 'bal' => 30],
                ['sl' => 62, 'name' => 'Fiber Bush', 'prvs' => 11, 'in' => 0, 'used' => 1, 'bal' => 10],
                ['sl' => 63, 'name' => 'Wheel Polish Drums', 'prvs' => 2, 'in' => 0, 'used' => 0, 'bal' => 2],
                ['sl' => 64, 'name' => 'Blank Guide', 'prvs' => 45, 'in' => 0, 'used' => 2, 'bal' => 43],
                ['sl' => 65, 'name' => 'Mixer Stick', 'prvs' => 11, 'in' => 0, 'used' => 4, 'bal' => 7],
                ['sl' => 66, 'name' => 'Knife Big', 'prvs' => 1, 'in' => 0, 'used' => 0, 'bal' => 1],
                ['sl' => 67, 'name' => 'Knife Small', 'prvs' => 10, 'in' => 0, 'used' => 0, 'bal' => 10],
                ['sl' => 68, 'name' => 'Plate Lab', 'prvs' => 3, 'in' => 0, 'used' => 0, 'bal' => 3],
                ['sl' => 69, 'name' => 'Sheet Pully', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 70, 'name' => 'Rod Cutting Blade', 'prvs' => 7, 'in' => 0, 'used' => 4, 'bal' => 3],
                ['sl' => 71, 'name' => 'Punching Cutter - 14L', 'prvs' => 17, 'in' => 0, 'used' => 0, 'bal' => 17],
                ['sl' => 72, 'name' => 'Punching Cutter - 18L', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
                ['sl' => 73, 'name' => 'Griss Nipple 4 mm', 'prvs' => 7, 'in' => 0, 'used' => 0, 'bal' => 7],
                ['sl' => 74, 'name' => 'Griss Nipple 5 mm', 'prvs' => 7, 'in' => 0, 'used' => 0, 'bal' => 7],
                ['sl' => 75, 'name' => 'Griss Nipple 6 mm', 'prvs' => 9, 'in' => 0, 'used' => 0, 'bal' => 9],
                ['sl' => 76, 'name' => 'Super Glue', 'prvs' => 10, 'in' => 0, 'used' => 0, 'bal' => 10],
                ['sl' => 77, 'name' => 'Light - Tube', 'prvs' => 25, 'in' => 0, 'used' => 0, 'bal' => 25],
                ['sl' => 78, 'name' => 'Light - LED', 'prvs' => 4, 'in' => 0, 'used' => 0, 'bal' => 4],
                ['sl' => 79, 'name' => 'Elct Tap', 'prvs' => 20, 'in' => 0, 'used' => 10, 'bal' => 10],
                ['sl' => 80, 'name' => 'Switch', 'prvs' => 9, 'in' => 0, 'used' => 0, 'bal' => 9],
                ['sl' => 81, 'name' => 'Cable', 'prvs' => 20, 'in' => 0, 'used' => 20, 'bal' => 0],
                ['sl' => 82, 'name' => 'Cable Tie', 'prvs' => 50, 'in' => 0, 'used' => 0, 'bal' => 50],
                ['sl' => 83, 'name' => 'Clip', 'prvs' => 50, 'in' => 0, 'used' => 30, 'bal' => 20],
                ['sl' => 84, 'name' => '2 Pin', 'prvs' => 6, 'in' => 0, 'used' => 3, 'bal' => 3],
                ['sl' => 85, 'name' => 'Cooling Fan', 'prvs' => 7, 'in' => 0, 'used' => 0, 'bal' => 7],
                ['sl' => 86, 'name' => 'Cilling Fan New', 'prvs' => 1, 'in' => 5, 'used' => 0, 'bal' => 6],
                ['sl' => 87, 'name' => 'Range', 'prvs' => 1, 'in' => 0, 'used' => 0, 'bal' => 1],
                ['sl' => 88, 'name' => 'Daly', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 89, 'name' => 'Tester', 'prvs' => 4, 'in' => 0, 'used' => 2, 'bal' => 2],
                ['sl' => 90, 'name' => 'Regulator', 'prvs' => 1, 'in' => 0, 'used' => 1, 'bal' => 0],
                ['sl' => 91, 'name' => 'Capasitor', 'prvs' => 7, 'in' => 0, 'used' => 6, 'bal' => 1],
                ['sl' => 92, 'name' => 'Ball Bulb', 'prvs' => 5, 'in' => 6, 'used' => 8, 'bal' => 3],
            ],

            'Belt Items' => [
                ['sl' => 1, 'name' => 'A-22', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 2, 'name' => 'A-25', 'prvs' => 10, 'in' => 0, 'used' => 1, 'bal' => 9],
                ['sl' => 3, 'name' => 'A-26', 'prvs' => 1, 'in' => 0, 'used' => 0, 'bal' => 1],
                ['sl' => 4, 'name' => 'A-28', 'prvs' => 2, 'in' => 0, 'used' => 2, 'bal' => 0],
                ['sl' => 5, 'name' => 'A-29', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 6, 'name' => 'A-30', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 7, 'name' => 'A-31', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 8, 'name' => 'A-32', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 9, 'name' => 'A-35', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
                ['sl' => 10, 'name' => 'A-36', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 11, 'name' => 'A-46', 'prvs' => 1, 'in' => 0, 'used' => 0, 'bal' => 1],
                ['sl' => 12, 'name' => 'A-52', 'prvs' => 2, 'in' => 0, 'used' => 0, 'bal' => 2],
                ['sl' => 13, 'name' => 'A-87', 'prvs' => 15, 'in' => 0, 'used' => 0, 'bal' => 15],
                ['sl' => 14, 'name' => 'B-42', 'prvs' => 5, 'in' => 0, 'used' => 1, 'bal' => 4],
                ['sl' => 15, 'name' => 'B-84', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
                ['sl' => 16, 'name' => 'M-26', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 17, 'name' => 'M-28', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 18, 'name' => 'M-29', 'prvs' => 2, 'in' => 0, 'used' => 1, 'bal' => 1],
                ['sl' => 19, 'name' => 'M-30', 'prvs' => 1, 'in' => 0, 'used' => 1, 'bal' => 0],
                ['sl' => 20, 'name' => 'M-31', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 21, 'name' => 'M-32', 'prvs' => 2, 'in' => 0, 'used' => 1, 'bal' => 1],
                ['sl' => 22, 'name' => 'M-33', 'prvs' => 3, 'in' => 0, 'used' => 0, 'bal' => 3],
                ['sl' => 23, 'name' => 'M-35', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 24, 'name' => 'M-36', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 25, 'name' => 'M-42', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 26, 'name' => 'HM-29', 'prvs' => 3, 'in' => 0, 'used' => 2, 'bal' => 1],
                ['sl' => 27, 'name' => 'HM-33', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
                ['sl' => 28, 'name' => 'HM-35', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 29, 'name' => 'HM-40', 'prvs' => 7, 'in' => 0, 'used' => 0, 'bal' => 7],
                ['sl' => 30, 'name' => 'HM-42', 'prvs' => 3, 'in' => 0, 'used' => 0, 'bal' => 3],
                ['sl' => 31, 'name' => 'HM-48', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 32, 'name' => 'HM-52', 'prvs' => 2, 'in' => 0, 'used' => 1, 'bal' => 1],
                ['sl' => 33, 'name' => 'HM-56', 'prvs' => 0, 'in' => 0, 'used' => 0, 'bal' => 0],
                ['sl' => 34, 'name' => 'HM-58', 'prvs' => 7, 'in' => 0, 'used' => 7, 'bal' => 0],
                ['sl' => 35, 'name' => 'K-17', 'prvs' => 4, 'in' => 0, 'used' => 1, 'bal' => 3],
                ['sl' => 36, 'name' => 'K-19', 'prvs' => 7, 'in' => 0, 'used' => 1, 'bal' => 6],
                ['sl' => 37, 'name' => 'PJ-260', 'prvs' => 15, 'in' => 0, 'used' => 2, 'bal' => 13],
                ['sl' => 38, 'name' => 'PJ-280', 'prvs' => 3, 'in' => 0, 'used' => 3, 'bal' => 0],
                ['sl' => 39, 'name' => 'PJ-300', 'prvs' => 9, 'in' => 0, 'used' => 2, 'bal' => 7],
                ['sl' => 40, 'name' => 'PJ-720', 'prvs' => 8, 'in' => 0, 'used' => 4, 'bal' => 4],
                ['sl' => 41, 'name' => '364-XL', 'prvs' => 8, 'in' => 0, 'used' => 2, 'bal' => 6],
                ['sl' => 42, 'name' => '190-XL', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
                ['sl' => 43, 'name' => '380-XL', 'prvs' => 3, 'in' => 0, 'used' => 0, 'bal' => 3],
                ['sl' => 44, 'name' => '210-XL', 'prvs' => 2, 'in' => 0, 'used' => 1, 'bal' => 1],
                ['sl' => 45, 'name' => '110-XL', 'prvs' => 14, 'in' => 0, 'used' => 0, 'bal' => 14],
                ['sl' => 46, 'name' => '90-XL', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 47, 'name' => '180-XL', 'prvs' => 2, 'in' => 0, 'used' => 0, 'bal' => 2],
                ['sl' => 48, 'name' => '480-L', 'prvs' => 3, 'in' => 0, 'used' => 0, 'bal' => 3],
                ['sl' => 49, 'name' => '210-L', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
                ['sl' => 50, 'name' => '187-L', 'prvs' => 4, 'in' => 0, 'used' => 0, 'bal' => 4],
                ['sl' => 51, 'name' => '322-L', 'prvs' => 2, 'in' => 0, 'used' => 0, 'bal' => 2],
                ['sl' => 52, 'name' => 'Cord Belt', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
            ],

            'Bearing Items' => [
                ['sl' => 1, 'name' => '204', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 2, 'name' => '205', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 3, 'name' => '607', 'prvs' => 15, 'in' => 0, 'used' => 0, 'bal' => 15],
                ['sl' => 4, 'name' => '608', 'prvs' => 18, 'in' => 0, 'used' => 1, 'bal' => 17],
                ['sl' => 5, 'name' => '626', 'prvs' => 13, 'in' => 0, 'used' => 5, 'bal' => 8],
                ['sl' => 6, 'name' => '627', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 7, 'name' => '628', 'prvs' => 10, 'in' => 0, 'used' => 1, 'bal' => 9],
                ['sl' => 8, 'name' => '1616', 'prvs' => 3, 'in' => 0, 'used' => 0, 'bal' => 3],
                ['sl' => 9, 'name' => '3200', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 10, 'name' => '3205', 'prvs' => 7, 'in' => 0, 'used' => 0, 'bal' => 7],
                ['sl' => 11, 'name' => '6000', 'prvs' => 10, 'in' => 0, 'used' => 0, 'bal' => 10],
                ['sl' => 12, 'name' => '6001', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 13, 'name' => '6002', 'prvs' => 7, 'in' => 0, 'used' => 6, 'bal' => 1],
                ['sl' => 14, 'name' => '6003', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 15, 'name' => '6004', 'prvs' => 11, 'in' => 0, 'used' => 2, 'bal' => 9],
                ['sl' => 16, 'name' => '6005', 'prvs' => 8, 'in' => 0, 'used' => 2, 'bal' => 6],
                ['sl' => 17, 'name' => '6007', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
                ['sl' => 18, 'name' => '6200', 'prvs' => 5, 'in' => 0, 'used' => 0, 'bal' => 5],
                ['sl' => 19, 'name' => '6201', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 20, 'name' => '6202', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 21, 'name' => '6203', 'prvs' => 8, 'in' => 0, 'used' => 2, 'bal' => 6],
                ['sl' => 22, 'name' => '6204', 'prvs' => 8, 'in' => 0, 'used' => 1, 'bal' => 7],
                ['sl' => 23, 'name' => '6205', 'prvs' => 13, 'in' => 0, 'used' => 1, 'bal' => 12],
                ['sl' => 24, 'name' => '6206', 'prvs' => 4, 'in' => 0, 'used' => 0, 'bal' => 4],
                ['sl' => 25, 'name' => '6207', 'prvs' => 3, 'in' => 0, 'used' => 2, 'bal' => 1],
                ['sl' => 26, 'name' => '6209', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 27, 'name' => '6300', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 28, 'name' => '6301', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 29, 'name' => '6302', 'prvs' => 12, 'in' => 0, 'used' => 1, 'bal' => 11],
                ['sl' => 30, 'name' => '6303', 'prvs' => 8, 'in' => 0, 'used' => 1, 'bal' => 7],
                ['sl' => 31, 'name' => '6304', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
                ['sl' => 32, 'name' => '6306', 'prvs' => 6, 'in' => 0, 'used' => 0, 'bal' => 6],
            ],

            'Otherts Items' => [
                ['sl' => 1, 'name' => 'Carton - 10*8*8', 'prvs' => 100, 'in' => 0, 'used' => 20, 'bal' => 80],
                ['sl' => 2, 'name' => 'Carton - 12*10*10', 'prvs' => 340, 'in' => 200, 'used' => 120, 'bal' => 420],
                ['sl' => 3, 'name' => 'Carton - 14*12*12', 'prvs' => 340, 'in' => 0, 'used' => 260, 'bal' => 80],
                ['sl' => 4, 'name' => 'Carton - 16*14*14', 'prvs' => 240, 'in' => 0, 'used' => 20, 'bal' => 220],
                ['sl' => 5, 'name' => 'Poly- Packing- 7*10', 'prvs' => 0, 'in' => 30, 'used' => 10, 'bal' => 20],
                ['sl' => 6, 'name' => 'Poly- Packing- 8*12', 'prvs' => 0, 'in' => 30, 'used' => 10, 'bal' => 20],
                ['sl' => 7, 'name' => 'Poly- Packing- 9*12', 'prvs' => 0, 'in' => 30, 'used' => 5, 'bal' => 25],
                ['sl' => 8, 'name' => 'Poly- Packing- 10*12', 'prvs' => 0, 'in' => 30, 'used' => 0, 'bal' => 30],
                ['sl' => 9, 'name' => 'Packing Tap', 'prvs' => 85, 'in' => 0, 'used' => 70, 'bal' => 15],
                ['sl' => 10, 'name' => 'Both Tap', 'prvs' => 6, 'in' => 20, 'used' => 17, 'bal' => 9],
                ['sl' => 11, 'name' => 'Zipper Poly Small', 'prvs' => 13, 'in' => 0, 'used' => 4, 'bal' => 9],
                ['sl' => 12, 'name' => 'Zipper Poly Big', 'prvs' => 5, 'in' => 12, 'used' => 9, 'bal' => 8],
                ['sl' => 13, 'name' => 'Millat Powder', 'prvs' => 12, 'in' => 0, 'used' => 5, 'bal' => 7],
                ['sl' => 14, 'name' => 'Tissue Box', 'prvs' => 3, 'in' => 0, 'used' => 3, 'bal' => 0],
                ['sl' => 15, 'name' => 'Pen Black', 'prvs' => 11, 'in' => 36, 'used' => 44, 'bal' => 3],
                ['sl' => 16, 'name' => 'Pen Red', 'prvs' => 15, 'in' => 0, 'used' => 8, 'bal' => 7],
                ['sl' => 17, 'name' => 'Marker Pen', 'prvs' => 13, 'in' => 0, 'used' => 10, 'bal' => 3],
                ['sl' => 18, 'name' => 'Highlighter', 'prvs' => 10, 'in' => 0, 'used' => 0, 'bal' => 10],
                ['sl' => 19, 'name' => 'Correction Pen', 'prvs' => 2, 'in' => 0, 'used' => 2, 'bal' => 0],
                ['sl' => 20, 'name' => 'Pencil', 'prvs' => 10, 'in' => 0, 'used' => 0, 'bal' => 10],
                ['sl' => 21, 'name' => 'Staplar Pin', 'prvs' => 10, 'in' => 0, 'used' => 6, 'bal' => 4],
                ['sl' => 22, 'name' => 'Pencil Battary', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 23, 'name' => 'Pencil Battary Small', 'prvs' => 2, 'in' => 0, 'used' => 0, 'bal' => 2],
                ['sl' => 24, 'name' => 'Varniar Battary', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 25, 'name' => 'Scrap', 'prvs' => 3, 'in' => 0, 'used' => 1, 'bal' => 2],
                ['sl' => 26, 'name' => 'Ditergent Powder', 'prvs' => 10, 'in' => 0, 'used' => 10, 'bal' => 0],
                ['sl' => 27, 'name' => 'Hand Soap', 'prvs' => 12, 'in' => 10, 'used' => 21, 'bal' => 1],
                ['sl' => 28, 'name' => 'Baking Soda', 'prvs' => 8, 'in' => 5, 'used' => 9, 'bal' => 4],
                ['sl' => 29, 'name' => 'Glass Putting', 'prvs' => 5, 'in' => 0, 'used' => 5, 'bal' => 0],
                ['sl' => 30, 'name' => 'Eye Glass', 'prvs' => 10, 'in' => 0, 'used' => 0, 'bal' => 10],
                ['sl' => 31, 'name' => 'Face Mask', 'prvs' => 2, 'in' => 0, 'used' => 1, 'bal' => 1],
                ['sl' => 32, 'name' => 'Chalk (Malayshia)', 'prvs' => 2, 'in' => 4, 'used' => 6, 'bal' => 0],
            ],

            'Documents Items' => [
                ['sl' => 1, 'name' => 'Job Order Book', 'prvs' => 0, 'in' => 32, 'used' => 11, 'bal' => 21],
                ['sl' => 2, 'name' => 'Sample Order Book', 'prvs' => 2, 'in' => 32, 'used' => 0, 'bal' => 34],
                ['sl' => 3, 'name' => 'Gate Pass (Challan)', 'prvs' => 40, 'in' => 0, 'used' => 2, 'bal' => 38],
                ['sl' => 4, 'name' => 'Dailivery Challan', 'prvs' => 15, 'in' => 0, 'used' => 1, 'bal' => 14],
                ['sl' => 5, 'name' => 'Gate Pass Small', 'prvs' => 14, 'in' => 0, 'used' => 6, 'bal' => 8],
                ['sl' => 6, 'name' => 'Daily Production Status(R/S)', 'prvs' => 42, 'in' => 0, 'used' => 2, 'bal' => 40],
                ['sl' => 7, 'name' => 'Daily Dailivery Details', 'prvs' => 57, 'in' => 0, 'used' => 2, 'bal' => 55],
                ['sl' => 8, 'name' => 'Daily Turning Schedule', 'prvs' => 6, 'in' => 0, 'used' => 1, 'bal' => 5],
                ['sl' => 9, 'name' => 'Daily Production Status Turning', 'prvs' => 33, 'in' => 0, 'used' => 1, 'bal' => 32],
                ['sl' => 10, 'name' => 'Tiffin Bill', 'prvs' => 9, 'in' => 0, 'used' => 7, 'bal' => 2],
                ['sl' => 11, 'name' => 'Launch Bill', 'prvs' => 18, 'in' => 0, 'used' => 4, 'bal' => 14],
                ['sl' => 12, 'name' => 'Convence Bill', 'prvs' => 25, 'in' => 0, 'used' => 5, 'bal' => 20],
                ['sl' => 13, 'name' => 'Credit Voucher', 'prvs' => 29, 'in' => 0, 'used' => 0, 'bal' => 29],
                ['sl' => 14, 'name' => 'Devit Voucher', 'prvs' => 17, 'in' => 0, 'used' => 4, 'bal' => 13],
                ['sl' => 15, 'name' => 'Requirments Book', 'prvs' => 8, 'in' => 0, 'used' => 2, 'bal' => 6],
                ['sl' => 16, 'name' => 'Sample Card', 'prvs' => 100, 'in' => 0, 'used' => 100, 'bal' => 0],
                ['sl' => 17, 'name' => 'Job Card', 'prvs' => 600, 'in' => 0, 'used' => 500, 'bal' => 100],
                ['sl' => 18, 'name' => 'Attendence Card', 'prvs' => 800, 'in' => 0, 'used' => 100, 'bal' => 700],
                ['sl' => 19, 'name' => 'Leave From', 'prvs' => 16, 'in' => 0, 'used' => 1, 'bal' => 15],
                ['sl' => 20, 'name' => 'Job Order (Elastic)', 'prvs' => 11, 'in' => 0, 'used' => 2, 'bal' => 9],
                ['sl' => 21, 'name' => 'Dailivery Challan (Elastic)', 'prvs' => 4, 'in' => 0, 'used' => 2, 'bal' => 2],
                ['sl' => 22, 'name' => 'Register No 12', 'prvs' => 8, 'in' => 0, 'used' => 0, 'bal' => 8],
                ['sl' => 23, 'name' => 'Register No 24', 'prvs' => 8, 'in' => 0, 'used' => 8, 'bal' => 0],
                ['sl' => 24, 'name' => 'Register No 32', 'prvs' => 6, 'in' => 0, 'used' => 6, 'bal' => 0],
                ['sl' => 25, 'name' => 'Ledger Book', 'prvs' => 4, 'in' => 0, 'used' => 1, 'bal' => 3],
                ['sl' => 26, 'name' => 'Kham A4', 'prvs' => 1250, 'in' => 0, 'used' => 200, 'bal' => 1050],
                ['sl' => 27, 'name' => 'Kham Small', 'prvs' => 500, 'in' => 0, 'used' => 0, 'bal' => 500],
                ['sl' => 28, 'name' => 'Office File A4', 'prvs' => 260, 'in' => 0, 'used' => 40, 'bal' => 220],
            ],

            'Elastic Spare Parts Items' => [
                ['sl' => 1, 'name' => 'Needle', 'prvs' => 100, 'in' => 1000, 'used' => 900, 'bal' => 200],
                ['sl' => 2, 'name' => 'Hand Needle (Chaina)', 'prvs' => 20, 'in' => 100, 'used' => 5, 'bal' => 115],
                ['sl' => 3, 'name' => 'Feeder', 'prvs' => 800, 'in' => 400, 'used' => 400, 'bal' => 800],
                ['sl' => 4, 'name' => 'Comez', 'prvs' => 18, 'in' => 30, 'used' => 35, 'bal' => 13],
                ['sl' => 5, 'name' => 'J - Pin', 'prvs' => 50, 'in' => 400, 'used' => 350, 'bal' => 100],
                ['sl' => 6, 'name' => 'Cutter', 'prvs' => 0, 'in' => 20, 'used' => 14, 'bal' => 6],
                ['sl' => 7, 'name' => 'Poly 16*22', 'prvs' => 0, 'in' => 30, 'used' => 25, 'bal' => 5],
                ['sl' => 8, 'name' => 'Poly 26*36', 'prvs' => 5, 'in' => 20, 'used' => 20, 'bal' => 5],
            ],
        ];

        // Create or find Monthly Statement for August - 2026
        $statement = MonthlyPartsStatement::firstOrCreate(
            ['month_year' => '2026-08'],
            [
                'title' => 'Monthly Statement Of Store (Parts & Ohters)',
                'presented_by' => 'MD. Khalilur Rahaman (Store In-Charge Officer)',
                'created_by' => $creatorId,
            ]
        );

        $statement->items()->delete();

        $overallSl = 1;
        $totalPrvs = 0;
        $totalIn = 0;
        $totalStock = 0;
        $totalUsed = 0;
        $totalBal = 0;

        foreach ($sections as $sectionName => $items) {
            foreach ($items as $itemData) {
                // Ensure Master SparePart exists
                $partCode = 'PRT-' . strtoupper(Str::slug(substr($sectionName, 0, 4) . '-' . $itemData['name']));
                $sparePart = SparePart::firstOrCreate(
                    ['code' => $partCode],
                    [
                        'name' => $itemData['name'],
                        'section' => $sectionName,
                        'uom' => 'Pis',
                        'unit_price' => 0.00,
                        'current_stock' => $itemData['bal'],
                        'reorder_level' => 5,
                    ]
                );

                $totStock = $itemData['prvs'] + $itemData['in'];
                if ($sectionName === 'Otherts Items' && $itemData['sl'] === 2 && $itemData['in'] === 0) {
                    $totStock = 540;
                }

                $statement->items()->create([
                    'spare_part_id' => $sparePart->id,
                    'sl_no' => $overallSl++,
                    'section' => $sectionName,
                    'item_name' => $itemData['name'],
                    'uom' => 'Pis',
                    'unit_price' => $sparePart->unit_price ?? 0.00,
                    'prvs_stock' => $itemData['prvs'],
                    'prvs_stock_price' => 0.00,
                    'store_in' => $itemData['in'],
                    'store_in_price' => 0.00,
                    'total_stock' => $totStock,
                    'total_stock_price' => 0.00,
                    'used' => $itemData['used'],
                    'used_price' => 0.00,
                    'new_balance' => $itemData['bal'],
                    'balance_price' => 0.00,
                ]);

                $totalPrvs += $itemData['prvs'];
                $totalIn += $itemData['in'];
                $totalStock += $totStock;
                $totalUsed += $itemData['used'];
                $totalBal += $itemData['bal'];
            }
        }

        $statement->update([
            'total_prvs_stock' => $totalPrvs,
            'total_store_in' => $totalIn,
            'total_stock' => $totalStock,
            'total_used' => $totalUsed,
            'total_balance' => $totalBal,
        ]);
    }
}
