<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['victim_id', 'criterion_id', 'score'])]
class VictimScore extends Model
{
    use HasFactory;

    protected $casts = [
        'score' => 'double',
    ];

    public function victim()
    {
        return $this->belongsTo(Victim::class);
    }

    public function criterion()
    {
        return $this->belongsTo(Criterion::class);
    }
}
