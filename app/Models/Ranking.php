<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['disaster_id', 'victim_id', 'preference_value', 'rank_order'])]
class Ranking extends Model
{
    use HasFactory;

    protected $casts = [
        'preference_value' => 'double',
        'rank_order' => 'integer',
    ];

    public function disaster()
    {
        return $this->belongsTo(Disaster::class);
    }

    public function victim()
    {
        return $this->belongsTo(Victim::class);
    }
}
