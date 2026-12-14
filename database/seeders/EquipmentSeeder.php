<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the major equipment catalog.
     */
    public function run(): void
    {
        $names = [
            'Dumbbells',
            'Barbell',
            'Cable Machine',
            'Exercise Bands',
            'Kettlebell',
            'Medicine Ball',
            'Pull-Up Bar',
            'Bench',
            'Squat Rack',
            'Machine',
        ];

        foreach ($names as $name) {
            Equipment::query()->firstOrCreate(['name' => $name]);
        }
    }
}
