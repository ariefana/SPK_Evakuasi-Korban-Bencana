<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Disaster;
use App\Models\Criterion;
use App\Models\Victim;
use App\Models\VictimScore;
use App\Models\AhpMatrix;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Seed Users
            User::factory()->create([
                'name' => 'Administrator',
                'email' => 'admin@evakuasi.id',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]);

            User::factory()->create([
                'name' => 'Petugas Lapangan',
                'email' => 'petugas@evakuasi.id',
                'password' => bcrypt('password'),
                'role' => 'petugas',
            ]);

            // 2. Seed Criteria
            $criteriaData = [
                ['code' => 'C1', 'name' => 'Tingkat Cedera', 'type' => 'benefit', 'description' => 'Keparahan luka fisik korban', 'weight' => 0.3000],
                ['code' => 'C2', 'name' => 'Usia', 'type' => 'benefit', 'description' => 'Kerentanan usia (balita/lansia diprioritaskan)', 'weight' => 0.1500],
                ['code' => 'C3', 'name' => 'Tingkat Kesadaran', 'type' => 'benefit', 'description' => 'Kondisi respon neurologis korban', 'weight' => 0.2000],
                ['code' => 'C4', 'name' => 'Risiko Lokasi', 'type' => 'benefit', 'description' => 'Bahaya di titik keberadaan korban', 'weight' => 0.1000],
                ['code' => 'C5', 'name' => 'Jarak Tim Evakuasi', 'type' => 'cost', 'description' => 'Jarak tempuh tim penyelamat ke korban', 'weight' => 0.1500],
                ['code' => 'C6', 'name' => 'Akses Jalan', 'type' => 'benefit', 'description' => 'Kemudahan jalur penyelamatan', 'weight' => 0.0600],
                ['code' => 'C7', 'name' => 'Kondisi Cuaca', 'type' => 'benefit', 'description' => 'Kondisi cuaca di area korban', 'weight' => 0.0400],
            ];

            $criteriaModels = [];
            foreach ($criteriaData as $c) {
                $criteriaModels[$c['code']] = Criterion::create($c);
            }

            // 3. Seed AHP Matrix (Global)
            // Seed all 21 pairs as equal importance (value = 1.0)
            $critList = array_values($criteriaModels);
            $n = count($critList);
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    AhpMatrix::create([
                        'criterion_1_id' => $critList[$i]->id,
                        'criterion_2_id' => $critList[$j]->id,
                        'score_value' => 1.0000,
                    ]);
                }
            }

            // 4. Seed Disasters
            $disastersData = [
                ['name' => 'Banjir Bandang Imogiri', 'location' => 'Imogiri, Bantul, DIY', 'date' => '2026-07-15', 'status' => 'Aktif'],
                ['name' => 'Gempa Bumi Wonosari', 'location' => 'Wonosari, Gunungkidul, DIY', 'date' => '2026-07-18', 'status' => 'Aktif'],
                ['name' => 'Tanah Longsor Prambanan', 'location' => 'Prambanan, Sleman, DIY', 'date' => '2026-07-20', 'status' => 'Selesai'],
            ];

            $disasters = [];
            foreach ($disastersData as $d) {
                $disasters[] = Disaster::create($d);
            }

            // 5. Seed Victims for Banjir Bandang Imogiri (id: 1)
            $victimsData = [
                [
                    'name' => 'Suhardi', 'age' => 65, 'gender' => 'Laki-laki',
                    'lat' => -7.8890, 'lng' => 110.3280, 'status' => 'Menunggu',
                    'scores' => ['C1' => 90, 'C2' => 80, 'C3' => 30, 'C4' => 80, 'C5' => 2.5, 'C6' => 20, 'C7' => 30]
                ],
                [
                    'name' => 'Rini Astuti', 'age' => 8, 'gender' => 'Perempuan',
                    'lat' => -7.8860, 'lng' => 110.3250, 'status' => 'Menunggu',
                    'scores' => ['C1' => 60, 'C2' => 90, 'C3' => 100, 'C4' => 50, 'C5' => 0.8, 'C6' => 80, 'C7' => 70]
                ],
                [
                    'name' => 'Budi Santoso', 'age' => 32, 'gender' => 'Laki-laki',
                    'lat' => -7.8920, 'lng' => 110.3320, 'status' => 'Proses',
                    'scores' => ['C1' => 95, 'C2' => 40, 'C3' => 60, 'C4' => 90, 'C5' => 4.1, 'C6' => 10, 'C7' => 30]
                ],
                [
                    'name' => 'Siti Rahma', 'age' => 82, 'gender' => 'Perempuan',
                    'lat' => -7.8830, 'lng' => 110.3210, 'status' => 'Menunggu',
                    'scores' => ['C1' => 30, 'C2' => 95, 'C3' => 100, 'C4' => 80, 'C5' => 1.2, 'C6' => 80, 'C7' => 70]
                ],
                [
                    'name' => 'Andi Wijaya', 'age' => 25, 'gender' => 'Laki-laki',
                    'lat' => -7.8810, 'lng' => 110.3300, 'status' => 'Selesai',
                    'scores' => ['C1' => 20, 'C2' => 30, 'C3' => 100, 'C4' => 30, 'C5' => 3.0, 'C6' => 100, 'C7' => 100]
                ]
            ];

            foreach ($victimsData as $vData) {
                $scores = $vData['scores'];
                unset($vData['scores']);
                
                $victim = $disasters[0]->victims()->create($vData);
                
                foreach ($scores as $code => $scoreVal) {
                    VictimScore::create([
                        'victim_id' => $victim->id,
                        'criterion_id' => $criteriaModels[$code]->id,
                        'score' => $scoreVal
                    ]);
                }
            }
        });
    }
}
