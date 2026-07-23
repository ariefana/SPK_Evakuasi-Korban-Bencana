<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['criterion_1_id', 'criterion_2_id', 'score_value'])]
class AhpMatrix extends Model
{
    use HasFactory;

    protected $casts = [
        'score_value' => 'double',
    ];

    public function criterion1()
    {
        return $this->belongsTo(Criterion::class, 'criterion_1_id');
    }

    public function criterion2()
    {
        return $this->belongsTo(Criterion::class, 'criterion_2_id');
    }
}
