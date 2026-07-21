<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class EvakuasiController extends Controller
{
    // Default Mock Data
    private function getMockDisasters()
    {
        return [
            ['id' => 1, 'name' => 'Banjir Bandang Imogiri', 'location' => 'Imogiri, Bantul, DIY', 'date' => '2026-07-15', 'status' => 'Aktif', 'victims_count' => 5],
            ['id' => 2, 'name' => 'Gempa Bumi Wonosari', 'location' => 'Wonosari, Gunungkidul, DIY', 'date' => '2026-07-18', 'status' => 'Aktif', 'victims_count' => 0],
            ['id' => 3, 'name' => 'Tanah Longsor Prambanan', 'location' => 'Prambanan, Sleman, DIY', 'date' => '2026-07-20', 'status' => 'Selesai', 'victims_count' => 3],
        ];
    }

    private function getMockCriteria()
    {
        return [
            ['code' => 'C1', 'name' => 'Tingkat Cedera', 'type' => 'benefit', 'description' => 'Keparahan luka fisik korban'],
            ['code' => 'C2', 'name' => 'Usia', 'type' => 'benefit', 'description' => 'Kerentanan usia (balita/lansia diprioritaskan)'],
            ['code' => 'C3', 'name' => 'Tingkat Kesadaran', 'type' => 'benefit', 'description' => 'Kondisi respon neurologis korban'],
            ['code' => 'C4', 'name' => 'Risiko Lokasi', 'type' => 'benefit', 'description' => 'Bahaya di titik keberadaan korban'],
            ['code' => 'C5', 'name' => 'Jarak Tim Evakuasi', 'type' => 'cost', 'description' => 'Jarak tempuh tim penyelamat ke korban'],
            ['code' => 'C6', 'name' => 'Akses Jalan', 'type' => 'benefit', 'description' => 'Kemudahan jalur penyelamatan'],
            ['code' => 'C7', 'name' => 'Kondisi Cuaca', 'type' => 'benefit', 'description' => 'Kondisi cuaca di area korban'],
        ];
    }

    private function getMockVictims()
    {
        return [
            [
                'id' => 1,
                'disaster_id' => 1,
                'name' => 'Suhardi',
                'age' => 65,
                'gender' => 'Laki-laki',
                'lat' => -7.8890,
                'lng' => 110.3280,
                'status' => 'Menunggu',
                'scores' => [
                    'C1' => 90, // Kritis
                    'C2' => 80, // Lansia
                    'C3' => 30, // Somnolen (kesadaran menurun)
                    'C4' => 80, // Risiko tinggi (pinggir sungai)
                    'C5' => 2.5, // 2.5 km
                    'C6' => 20, // Rusak Berat
                    'C7' => 30, // Hujan Lebat
                ]
            ],
            [
                'id' => 2,
                'disaster_id' => 1,
                'name' => 'Rini Astuti',
                'age' => 8,
                'gender' => 'Perempuan',
                'lat' => -7.8860,
                'lng' => 110.3250,
                'status' => 'Menunggu',
                'scores' => [
                    'C1' => 60, // Sedang
                    'C2' => 90, // Anak-anak
                    'C3' => 100, // Sadar Penuh
                    'C4' => 50, // Risiko Sedang
                    'C5' => 0.8, // 0.8 km
                    'C6' => 80, // Cukup Baik
                    'C7' => 70, // Gerimis
                ]
            ],
            [
                'id' => 3,
                'disaster_id' => 1,
                'name' => 'Budi Santoso',
                'age' => 32,
                'gender' => 'Laki-laki',
                'lat' => -7.8920,
                'lng' => 110.3320,
                'status' => 'Proses',
                'scores' => [
                    'C1' => 95, // Kritis
                    'C2' => 40, // Dewasa
                    'C3' => 60, // Apatis
                    'C4' => 90, // Sangat Berbahaya
                    'C5' => 4.1, // 4.1 km
                    'C6' => 10, // Jalan Terputus
                    'C7' => 30, // Hujan Lebat
                ]
            ],
            [
                'id' => 4,
                'disaster_id' => 1,
                'name' => 'Siti Rahma',
                'age' => 82,
                'gender' => 'Perempuan',
                'lat' => -7.8830,
                'lng' => 110.3210,
                'status' => 'Menunggu',
                'scores' => [
                    'C1' => 30, // Ringan
                    'C2' => 95, // Sangat Tua
                    'C3' => 100, // Sadar Penuh
                    'C4' => 80, // Risiko tinggi
                    'C5' => 1.2, // 1.2 km
                    'C6' => 80, // Cukup Baik
                    'C7' => 70, // Gerimis
                ]
            ],
            [
                'id' => 5,
                'disaster_id' => 1,
                'name' => 'Andi Wijaya',
                'age' => 25,
                'gender' => 'Laki-laki',
                'lat' => -7.8810,
                'lng' => 110.3300,
                'status' => 'Selesai',
                'scores' => [
                    'C1' => 20, // Luka Ringan
                    'C2' => 30, // Dewasa Muda
                    'C3' => 100, // Sadar Penuh
                    'C4' => 30, // Risiko Rendah
                    'C5' => 3.0, // 3 km
                    'C6' => 100, // Terbuka / Aman
                    'C7' => 100, // Cerah
                ]
            ]
        ];
    }

    public function dashboard()
    {
        $disasters = $this->getMockDisasters();
        $victims = $this->getMockVictims();

        $stats = [
            'total_victims' => count($victims),
            'waiting' => collect($victims)->where('status', 'Menunggu')->count(),
            'process' => collect($victims)->where('status', 'Proses')->count(),
            'done' => collect($victims)->where('status', 'Selesai')->count(),
            'active_disasters' => collect($disasters)->where('status', 'Aktif')->count(),
        ];

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'disasters' => $disasters,
            'victims' => $victims,
        ]);
    }

    public function disasters()
    {
        return Inertia::render('Disasters/Index', [
            'disasters' => $this->getMockDisasters(),
        ]);
    }

    public function victims()
    {
        return Inertia::render('Victims/Index', [
            'disasters' => $this->getMockDisasters(),
            'victims' => $this->getMockVictims(),
            'criteria' => $this->getMockCriteria(),
        ]);
    }

    public function calculate()
    {
        return Inertia::render('SPK/Calculate', [
            'criteria' => $this->getMockCriteria(),
            'victims' => $this->getMockVictims(),
        ]);
    }

    public function rankings()
    {
        return Inertia::render('SPK/Rankings', [
            'criteria' => $this->getMockCriteria(),
            'victims' => $this->getMockVictims(),
        ]);
    }
}
