<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('room_capacities')) {
            $matrix = [
                // Venue 1: Ruang Rapat Lantai 1 (Kapasitas maks ~24)
                ['venue_id' => 1, 'layout' => 'Theatre', 'capacity_without_sofa' => 24, 'capacity_with_sofa' => 20, 'with_sofa_available' => true],
                ['venue_id' => 1, 'layout' => 'Classroom', 'capacity_without_sofa' => 20, 'capacity_with_sofa' => 16, 'with_sofa_available' => true],
                ['venue_id' => 1, 'layout' => 'U-Shape', 'capacity_without_sofa' => 18, 'capacity_with_sofa' => 14, 'with_sofa_available' => true],
                ['venue_id' => 1, 'layout' => 'Boardroom', 'capacity_without_sofa' => 20, 'capacity_with_sofa' => 16, 'with_sofa_available' => true],
                ['venue_id' => 1, 'layout' => 'Pelantikan', 'capacity_without_sofa' => 24, 'capacity_with_sofa' => 20, 'with_sofa_available' => true],
                ['venue_id' => 1, 'layout' => 'Custom Layout', 'capacity_without_sofa' => 24, 'capacity_with_sofa' => 20, 'with_sofa_available' => true],

                // Venue 2: Vicon Lantai 3 (Kapasitas maks ~58)
                ['venue_id' => 2, 'layout' => 'Theatre', 'capacity_without_sofa' => 58, 'capacity_with_sofa' => 48, 'with_sofa_available' => true],
                ['venue_id' => 2, 'layout' => 'Classroom', 'capacity_without_sofa' => 45, 'capacity_with_sofa' => 36, 'with_sofa_available' => true],
                ['venue_id' => 2, 'layout' => 'U-Shape', 'capacity_without_sofa' => 35, 'capacity_with_sofa' => 28, 'with_sofa_available' => true],
                ['venue_id' => 2, 'layout' => 'Boardroom', 'capacity_without_sofa' => 30, 'capacity_with_sofa' => 25, 'with_sofa_available' => true],
                ['venue_id' => 2, 'layout' => 'Pelantikan', 'capacity_without_sofa' => 50, 'capacity_with_sofa' => 40, 'with_sofa_available' => true],
                ['venue_id' => 2, 'layout' => 'Custom Layout', 'capacity_without_sofa' => 58, 'capacity_with_sofa' => 48, 'with_sofa_available' => true],

                // Venue 3: Aula Lantai 4 (Kapasitas maks ~100)
                ['venue_id' => 3, 'layout' => 'Theatre', 'capacity_without_sofa' => 100, 'capacity_with_sofa' => 85, 'with_sofa_available' => true],
                ['venue_id' => 3, 'layout' => 'Classroom', 'capacity_without_sofa' => 80, 'capacity_with_sofa' => 65, 'with_sofa_available' => true],
                ['venue_id' => 3, 'layout' => 'U-Shape', 'capacity_without_sofa' => 50, 'capacity_with_sofa' => 40, 'with_sofa_available' => true],
                ['venue_id' => 3, 'layout' => 'Boardroom', 'capacity_without_sofa' => 40, 'capacity_with_sofa' => 35, 'with_sofa_available' => true],
                ['venue_id' => 3, 'layout' => 'Pelantikan', 'capacity_without_sofa' => 100, 'capacity_with_sofa' => 80, 'with_sofa_available' => true],
                ['venue_id' => 3, 'layout' => 'Custom Layout', 'capacity_without_sofa' => 100, 'capacity_with_sofa' => 85, 'with_sofa_available' => true],
            ];

            foreach ($matrix as $item) {
                DB::table('room_capacities')->updateOrInsert(
                    ['venue_id' => $item['venue_id'], 'layout' => $item['layout']],
                    array_merge($item, [
                        'updated_at' => now(),
                    ])
                );
            }
        }
    }

    public function down(): void
    {
        // Keep rows
    }
};
