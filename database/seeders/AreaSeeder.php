<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Every division, district, upazila, union, city corporation and pouroshova of Bangladesh, from
 * database/data/areas.json. It only fills an empty table: after that the list belongs to Admin > Areas.
 */
class AreaSeeder extends Seeder
{
    private array $rows = [];

    public function run(): void
    {
        if (Area::exists()) {
            return;
        }

        $this->rows = [];

        foreach (json_decode(file_get_contents(database_path('data/areas.json')), true, flags: JSON_THROW_ON_ERROR) as $division) {
            $top = $this->add(null, 'division', $division['name'], $division['bn']);

            foreach ($division['districts'] as $district) {
                $id = $this->add($top, 'district', $district['name'], $district['bn']);

                foreach ($district['upazilas'] as $upazila) {
                    $parent = $this->add($id, 'upazila', $upazila['name'], $upazila['bn']);
                    foreach ($upazila['unions'] as [$name, $bn]) {
                        $this->add($parent, 'union', $name, $bn, 9); // every union has nine wards by law
                    }
                }
                foreach ($district['cities'] as [$name, $bn, $wards]) {
                    $this->add($id, 'city', $name, $bn, $wards);
                }
                foreach ($district['pouroshovas'] as [$name, $bn, $wards]) {
                    $this->add($id, 'pouroshova', $name, $bn, $wards);
                }
            }
        }

        DB::transaction(function () {
            foreach (array_chunk($this->rows, 500) as $chunk) {
                Area::insert($chunk);
            }
        });
    }

    private function add(?int $parent, string $type, string $name, string $bn, ?int $wards = null): int
    {
        $id = count($this->rows) + 1;
        $this->rows[] = ['id' => $id, 'parent_id' => $parent, 'type' => $type, 'name' => $name, 'bn_name' => $bn, 'wards' => $wards];

        return $id;
    }
}
