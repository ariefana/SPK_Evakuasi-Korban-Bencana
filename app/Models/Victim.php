<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['disaster_id', 'name', 'age', 'gender', 'lat', 'lng', 'status'])]
class Victim extends Model
{
    use HasFactory;

    protected $casts = [
        'lat' => 'double',
        'lng' => 'double',
        'age' => 'integer',
    ];

    public function disaster()
    {
        return $this->belongsTo(Disaster::class);
    }

    public function scores()
    {
        return $this->hasMany(VictimScore::class);
    }

    public function rankings()
    {
        return $this->hasMany(Ranking::class);
    }
}
