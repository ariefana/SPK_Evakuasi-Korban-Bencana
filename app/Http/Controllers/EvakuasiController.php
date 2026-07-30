<?php

namespace App\Http\Controllers;

use App\Models\Disaster;
use App\Models\Criterion;
use App\Models\Victim;
use App\Models\VictimScore;
use App\Models\AhpMatrix;
use App\Models\Ranking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EvakuasiController extends Controller
{
    // ==========================================
    // 1. DASHBOARD
    // ==========================================
    public function dashboard()
    {
        $disasters = Disaster::withCount('victims')->get();
        $victimsCount = Victim::count();

        // Map victims to match frontend structure
        $victims = Victim::with('scores.criterion')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($v) {
                $mappedScores = [];
                foreach ($v->scores as $score) {
                    $mappedScores[$score->criterion->code] = (double)$score->score;
                }
                return [
                    'id' => $v->id,
                    'disaster_id' => $v->disaster_id,
                    'name' => $v->name,
                    'age' => $v->age,
                    'gender' => $v->gender,
                    'lat' => (double)$v->lat,
                    'lng' => (double)$v->lng,
                    'status' => $v->status,
                    'scores' => $mappedScores
                ];
            });

        $stats = [
            'total_victims' => $victimsCount,
            'waiting' => Victim::where('status', 'Menunggu')->count(),
            'process' => Victim::where('status', 'Proses')->count(),
            'done' => Victim::where('status', 'Selesai')->count(),
            'active_disasters' => Disaster::where('status', 'Aktif')->count(),
        ];

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'disasters' => $disasters,
            'victims' => $victims,
        ]);
    }

    // ==========================================
    // 2. DISASTERS CRUD
    // ==========================================
    public function disasters()
    {
        if (auth()->user()->role !== 'admin') {
            return redirect()->route('dashboard')->withErrors(['error' => 'Hanya Administrator yang memiliki akses ke halaman ini.']);
        }

        return Inertia::render('Disasters/Index', [
            'disasters' => Disaster::withCount('victims')->get(),
        ]);
    }

    public function storeDisaster(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return abort(403, 'Aksi ini hanya diperbolehkan untuk Administrator.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'date' => 'required|date',
            'status' => 'required|string|in:Aktif,Selesai'
        ]);

        Disaster::create($validated);
        return redirect()->back()->with('success', 'Kejadian bencana berhasil ditambahkan.');
    }

    public function updateDisaster(Request $request, $id)
    {
        if (auth()->user()->role !== 'admin') {
            return abort(403, 'Aksi ini hanya diperbolehkan untuk Administrator.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'date' => 'required|date',
            'status' => 'required|string|in:Aktif,Selesai'
        ]);

        $disaster = Disaster::findOrFail($id);
        $disaster->update($validated);
        return redirect()->back()->with('success', 'Kejadian bencana berhasil diperbarui.');
    }

    public function destroyDisaster($id)
    {
        if (auth()->user()->role !== 'admin') {
            return abort(403, 'Aksi ini hanya diperbolehkan untuk Administrator.');
        }

        $disaster = Disaster::findOrFail($id);
        try {
            $disaster->delete();
            return redirect()->back()->with('success', 'Kejadian bencana berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menghapus! Bencana ini masih memiliki data korban terdaftar (onDelete restriction).']);
        }
    }

    // ==========================================
    // 3. VICTIMS CRUD
    // ==========================================
    public function victims(Request $request)
    {
        $disasterId = $request->query('disaster_id');
        if (!$disasterId) {
            $firstDisaster = Disaster::first();
            $disasterId = $firstDisaster ? $firstDisaster->id : null;
        }

        $victims = [];
        if ($disasterId) {
            $victims = Victim::where('disaster_id', $disasterId)
                ->with('scores.criterion')
                ->get()
                ->map(function ($v) {
                    $mappedScores = [];
                    foreach ($v->scores as $score) {
                        $mappedScores[$score->criterion->code] = (double)$score->score;
                    }
                    return [
                        'id' => $v->id,
                        'disaster_id' => $v->disaster_id,
                        'name' => $v->name,
                        'age' => $v->age,
                        'gender' => $v->gender,
                        'lat' => (double)$v->lat,
                        'lng' => (double)$v->lng,
                        'status' => $v->status,
                        'scores' => $mappedScores
                    ];
                });
        }

        return Inertia::render('Victims/Index', [
            'disasters' => Disaster::withCount('victims')->get(),
            'selectedDisasterId' => (int)$disasterId,
            'victims' => $victims,
            'criteria' => Criterion::all()
        ]);
    }

    public function storeVictim(Request $request)
    {
        if (auth()->user()->role !== 'petugas') {
            return abort(403, 'Aksi ini hanya diperbolehkan untuk Petugas Lapangan.');
        }

        $validated = $request->validate([
            'disaster_id' => 'required|exists:disasters,id',
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:0',
            'gender' => 'required|string|in:Laki-laki,Perempuan',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
            'status' => 'required|string|in:Menunggu,Proses,Selesai',
            'scores' => 'required|array'
        ]);

        DB::transaction(function () use ($validated) {
            $victim = Victim::create([
                'disaster_id' => $validated['disaster_id'],
                'name' => $validated['name'],
                'age' => $validated['age'],
                'gender' => $validated['gender'],
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'status' => $validated['status']
            ]);

            foreach ($validated['scores'] as $code => $scoreVal) {
                $criterion = Criterion::where('code', $code)->firstOrFail();
                VictimScore::create([
                    'victim_id' => $victim->id,
                    'criterion_id' => $criterion->id,
                    'score' => $scoreVal
                ]);
            }
        });

        return redirect()->back()->with('success', 'Data korban berhasil ditambahkan.');
    }

    public function updateVictim(Request $request, $id)
    {
        if (auth()->user()->role !== 'petugas') {
            return abort(403, 'Aksi ini hanya diperbolehkan untuk Petugas Lapangan.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:0',
            'gender' => 'required|string|in:Laki-laki,Perempuan',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
            'status' => 'required|string|in:Menunggu,Proses,Selesai',
            'scores' => 'required|array'
        ]);

        $victim = Victim::findOrFail($id);

        DB::transaction(function () use ($victim, $validated) {
            $victim->update([
                'name' => $validated['name'],
                'age' => $validated['age'],
                'gender' => $validated['gender'],
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'status' => $validated['status']
            ]);

            foreach ($validated['scores'] as $code => $scoreVal) {
                $criterion = Criterion::where('code', $code)->firstOrFail();
                VictimScore::updateOrCreate(
                    ['victim_id' => $victim->id, 'criterion_id' => $criterion->id],
                    ['score' => $scoreVal]
                );
            }
        });

        return redirect()->back()->with('success', 'Data korban berhasil diperbarui.');
    }

    public function destroyVictim($id)
    {
        if (auth()->user()->role !== 'petugas') {
            return abort(403, 'Aksi ini hanya diperbolehkan untuk Petugas Lapangan.');
        }

        $victim = Victim::findOrFail($id);
        $victim->delete();
        return redirect()->back()->with('success', 'Data korban berhasil dihapus.');
    }

    // ==========================================
    // 4. AHP WEIGHTS SAVE & CALCULATE
    // ==========================================
    public function calculate(Request $request)
    {
        $disasterId = $request->query('disaster_id');
        if (!$disasterId) {
            $firstDisaster = Disaster::first();
            $disasterId = $firstDisaster ? $firstDisaster->id : null;
        }

        $criteria = Criterion::orderBy('id')->get();
        
        // Reconstruct pairs state for AHP slider
        $pairs = [];
        $critList = $criteria->toArray();
        $n = count($critList);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $c1_id = $critList[$i]['id'];
                $c2_id = $critList[$j]['id'];

                $matrixRow = AhpMatrix::where('criterion_1_id', $c1_id)
                    ->where('criterion_2_id', $c2_id)
                    ->first();

                $sliderVal = 0;
                if ($matrixRow) {
                    $val = (double)$matrixRow->score_value;
                    if ($val == 1.0) {
                        $sliderVal = 0;
                    } elseif ($val > 1.0) {
                        // C1 is more important (score_value represents Saaty score directly)
                        $sliderVal = -((int)$val - 1);
                    } else {
                        // C2 is more important (score_value is 1 / Saaty)
                        $sliderVal = (int)round(1 / $val) - 1;
                    }
                }

                $pairs[] = [
                    'c1_id' => $c1_id,
                    'c2_id' => $c2_id,
                    'value' => $sliderVal
                ];
            }
        }

        $victims = [];
        if ($disasterId) {
            $victims = Victim::where('disaster_id', $disasterId)->with('scores.criterion')->get();
        }

        $topsisSteps = null;
        if ($disasterId && $victims->isNotEmpty()) {
            $topsisSteps = $this->getTopsisSteps($disasterId);
        }

        return Inertia::render('SPK/Calculate', [
            'disasters' => Disaster::withCount('victims')->get(),
            'selectedDisasterId' => (int)$disasterId,
            'criteria' => $criteria,
            'pairs' => $pairs,
            'topsisSteps' => $topsisSteps
        ]);
    }

    public function saveAhpWeights(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'error' => 'Aksi ditolak! Hanya Administrator yang dapat mengubah bobot kriteria.'
            ], 403);
        }

        $validated = $request->validate([
            'pairs' => 'required|array'
        ]);

        $criteria = Criterion::orderBy('id')->get();
        $n = $criteria->count();

        // 1. Build matrix M
        $matrix = [];
        for ($i = 0; $i < $n; $i++) {
            $matrix[$i] = array_fill(0, $n, 1.0);
        }

        $pairsInput = $validated['pairs'];
        $criteriaIds = $criteria->pluck('id')->toArray();

        foreach ($pairsInput as $p) {
            $c1_idx = array_search($p['c1_id'], $criteriaIds);
            $c2_idx = array_search($p['c2_id'], $criteriaIds);
            $val = (int)$p['value'];

            // Convert to Saaty score
            $saatyVal = 1.0;
            if ($val === 0) {
                $saatyVal = 1.0;
            } elseif ($val < 0) {
                $saatyVal = abs($val) + 1.0;
            } else {
                $saatyVal = 1.0 / ($val + 1.0);
            }

            if ($c1_idx !== false && $c2_idx !== false) {
                $matrix[$c1_idx][$c2_idx] = $saatyVal;
                $matrix[$c2_idx][$c1_idx] = 1.0 / $saatyVal;
            }
        }

        // 2. Column sums
        $colSums = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $n; $i++) {
                $colSums[$j] += $matrix[$i][$j];
            }
        }

        // 3. Normalize and calculate eigenvector
        $normMatrix = [];
        $weights = array_fill(0, $n, 0.0);
        for ($i = 0; $i < $n; $i++) {
            $normMatrix[$i] = [];
            $rowSum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $normMatrix[$i][$j] = $matrix[$i][$j] / $colSums[$j];
                $rowSum += $normMatrix[$i][$j];
            }
            $weights[$i] = $rowSum / $n;
        }

        // 4. Consistency check
        $mw = array_fill(0, $n, 0.0);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $mw[$i] += $matrix[$i][$j] * $weights[$j];
            }
        }

        $lambdas = array_fill(0, $n, 0.0);
        $lambdaSum = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $lambdas[$i] = $mw[$i] / $weights[$i];
            $lambdaSum += $lambdas[$i];
        }

        $lambdaMax = $lambdaSum / $n;
        $ci = ($lambdaMax - $n) / ($n - 1);
        $ri = 1.32; // Random Index for n=7
        $cr = $ci / $ri;

        if ($cr < 0.1) {
            DB::transaction(function () use ($criteria, $weights, $pairsInput) {
                // Update criteria weight
                foreach ($criteria as $index => $c) {
                    $c->update(['weight' => $weights[$index]]);
                }

                // Save to ahp_matrices
                foreach ($pairsInput as $p) {
                    $val = (int)$p['value'];
                    $saatyVal = 1.0;
                    if ($val === 0) {
                        $saatyVal = 1.0;
                    } elseif ($val < 0) {
                        $saatyVal = abs($val) + 1.0;
                    } else {
                        $saatyVal = 1.0 / ($val + 1.0);
                    }

                    AhpMatrix::updateOrCreate(
                        ['criterion_1_id' => $p['c1_id'], 'criterion_2_id' => $p['c2_id']],
                        ['score_value' => $saatyVal]
                    );
                }
            });

            return response()->json([
                'success' => true,
                'cr' => $cr,
                'weights' => $weights
            ]);
        } else {
            return response()->json([
                'success' => false,
                'error' => 'Rasio Konsistensi melebihi batas toleransi! CR = ' . round($cr, 4) . ' (Harus < 0.10)',
                'cr' => $cr
            ]);
        }
    }

    // ==========================================
    // 5. TOPSIS CALCULATE & RANKINGS
    // ==========================================
    public function rankings(Request $request)
    {
        $disasterId = $request->query('disaster_id');
        if (!$disasterId) {
            $firstDisaster = Disaster::first();
            $disasterId = $firstDisaster ? $firstDisaster->id : null;
        }

        $rankings = [];
        if ($disasterId) {
            // Trigger calculation
            $this->calculateTopsis($disasterId);

            // Fetch stored rankings
            $rankings = Ranking::where('disaster_id', $disasterId)
                ->with(['victim'])
                ->orderBy('rank_order')
                ->get()
                ->map(function ($r) {
                    return [
                        'victim' => [
                            'id' => $r->victim->id,
                            'name' => $r->victim->name,
                            'age' => $r->victim->age,
                            'gender' => $r->victim->gender,
                            'lat' => (double)$r->victim->lat,
                            'lng' => (double)$r->victim->lng,
                        ],
                        'v' => (double)$r->preference_value,
                        'rank_order' => $r->rank_order
                    ];
                });
        }

        return Inertia::render('SPK/Rankings', [
            'disasters' => Disaster::withCount('victims')->get(),
            'selectedDisasterId' => (int)$disasterId,
            'rankings' => $rankings,
            'criteria' => Criterion::all()
        ]);
    }

    private function calculateTopsis($disasterId)
    {
        $victims = Victim::where('disaster_id', $disasterId)->with('scores')->get();
        $criteria = Criterion::orderBy('id')->get();

        if ($victims->isEmpty()) {
            Ranking::where('disaster_id', $disasterId)->delete();
            return;
        }

        $m = $victims->count();
        $n = $criteria->count();

        // 1. Build Decision Matrix X
        $xMatrix = [];
        foreach ($victims as $i => $v) {
            $xMatrix[$i] = [];
            foreach ($criteria as $j => $c) {
                $score = $v->scores->where('criterion_id', $c->id)->first();
                $xMatrix[$i][$j] = $score ? (double)$score->score : 0.0;
            }
        }

        // 2. Normalization
        $ss = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $m; $i++) {
                $ss[$j] += $xMatrix[$i][$j] * $xMatrix[$i][$j];
            }
        }

        $rMatrix = [];
        for ($i = 0; $i < $m; $i++) {
            $rMatrix[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                $denom = sqrt($ss[$j]);
                $rMatrix[$i][$j] = $denom == 0 ? 0.0 : $xMatrix[$i][$j] / $denom;
            }
        }

        // 3. Weighted normalized matrix Y
        $yMatrix = [];
        for ($i = 0; $i < $m; $i++) {
            $yMatrix[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                $yMatrix[$i][$j] = $rMatrix[$i][$j] * (double)$criteria[$j]->weight;
            }
        }

        // 4. Positive and Negative Ideal Solutions (A+ and A-)
        $aPositive = [];
        $aNegative = [];
        for ($j = 0; $j < $n; $j++) {
            $colVals = [];
            for ($i = 0; $i < $m; $i++) {
                $colVals[] = $yMatrix[$i][$j];
            }

            $type = $criteria[$j]->type;
            if ($type === 'benefit') {
                $aPositive[$j] = max($colVals);
                $aNegative[$j] = min($colVals);
            } else {
                $aPositive[$j] = min($colVals);
                $aNegative[$j] = max($colVals);
            }
        }

        // 5. Distance and preference calculation
        $rankings = [];
        for ($i = 0; $i < $m; $i++) {
            $sumPos = 0.0;
            $sumNeg = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $sumPos += pow($yMatrix[$i][$j] - $aPositive[$j], 2);
                $sumNeg += pow($yMatrix[$i][$j] - $aNegative[$j], 2);
            }
            $dPos = sqrt($sumPos);
            $dNeg = sqrt($sumNeg);

            $denom = $dPos + $dNeg;
            $vVal = $denom == 0 ? 0.0 : $dNeg / $denom;

            $rankings[] = [
                'victim_id' => $victims[$i]->id,
                'preference_value' => $vVal
            ];
        }

        // Sort descending
        usort($rankings, function ($a, $b) {
            return $b['preference_value'] <=> $a['preference_value'];
        });

        // 6. Store to rankings table in a db transaction
        DB::transaction(function () use ($disasterId, $rankings) {
            Ranking::where('disaster_id', $disasterId)->delete();

            foreach ($rankings as $index => $r) {
                Ranking::create([
                    'disaster_id' => $disasterId,
                    'victim_id' => $r['victim_id'],
                    'preference_value' => $r['preference_value'],
                    'rank_order' => $index + 1
                ]);
            }
        });
    }

    private function getTopsisSteps($disasterId)
    {
        $victims = Victim::where('disaster_id', $disasterId)->with('scores')->get();
        $criteria = Criterion::orderBy('id')->get();

        if ($victims->isEmpty()) return null;

        $m = $victims->count();
        $n = $criteria->count();

        // 1. Build Decision Matrix X
        $xMatrix = [];
        foreach ($victims as $i => $v) {
            $xMatrix[$i] = [];
            foreach ($criteria as $j => $c) {
                $score = $v->scores->where('criterion_id', $c->id)->first();
                $xMatrix[$i][$j] = $score ? (double)$score->score : 0.0;
            }
        }

        // 2. Normalization
        $ss = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $m; $i++) {
                $ss[$j] += $xMatrix[$i][$j] * $xMatrix[$i][$j];
            }
        }

        $rMatrix = [];
        for ($i = 0; $i < $m; $i++) {
            $rMatrix[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                $denom = sqrt($ss[$j]);
                $rMatrix[$i][$j] = $denom == 0 ? 0.0 : $xMatrix[$i][$j] / $denom;
            }
        }

        // 3. Weighted normalized matrix Y
        $yMatrix = [];
        for ($i = 0; $i < $m; $i++) {
            $yMatrix[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                $yMatrix[$i][$j] = $rMatrix[$i][$j] * (double)$criteria[$j]->weight;
            }
        }

        // 4. Positive and Negative Ideal Solutions (A+ and A-)
        $aPositive = [];
        $aNegative = [];
        for ($j = 0; $j < $n; $j++) {
            $colVals = [];
            for ($i = 0; $i < $m; $i++) {
                $colVals[] = $yMatrix[$i][$j];
            }

            $type = $criteria[$j]->type;
            if ($type === 'benefit') {
                $aPositive[$j] = max($colVals);
                $aNegative[$j] = min($colVals);
            } else {
                $aPositive[$j] = min($colVals);
                $aNegative[$j] = max($colVals);
            }
        }

        // 5. Distance and preference calculation
        $dPositive = [];
        $dNegative = [];
        $rankings = [];
        for ($i = 0; $i < $m; $i++) {
            $sumPos = 0.0;
            $sumNeg = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $sumPos += pow($yMatrix[$i][$j] - $aPositive[$j], 2);
                $sumNeg += pow($yMatrix[$i][$j] - $aNegative[$j], 2);
            }
            $dPositive[$i] = sqrt($sumPos);
            $dNegative[$i] = sqrt($sumNeg);

            $denom = $dPositive[$i] + $dNegative[$i];
            $v = $denom == 0 ? 0.0 : $dNegative[$i] / $denom;

            $rankings[] = [
                'victim' => [
                    'id' => $victims[$i]->id,
                    'name' => $victims[$i]->name,
                    'age' => $victims[$i]->age,
                    'gender' => $victims[$i]->gender,
                ],
                'xRow' => $xMatrix[$i],
                'rRow' => $rMatrix[$i],
                'yRow' => $yMatrix[$i],
                'dPos' => $dPositive[$i],
                'dNeg' => $dNegative[$i],
                'v' => $v
            ];
        }

        usort($rankings, function ($a, $b) {
            return $b['v'] <=> $a['v'];
        });

        return [
            'xMatrix' => $xMatrix,
            'rMatrix' => $rMatrix,
            'yMatrix' => $yMatrix,
            'aPositive' => $aPositive,
            'aNegative' => $aNegative,
            'rankings' => $rankings
        ];
    }
}
