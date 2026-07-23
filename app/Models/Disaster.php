<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'location', 'date', 'status'])]
class Disaster extends Model
{
    use HasFactory;

    public function victims()
    {
        return $this->hasMany(Victim::class);
    }

    public function rankings()
    {
        return $this->hasMany(Ranking::class);
    }
}
