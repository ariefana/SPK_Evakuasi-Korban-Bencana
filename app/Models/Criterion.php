<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['code', 'name', 'type', 'description', 'weight'])]
class Criterion extends Model
{
    use HasFactory;

    public function scores()
    {
        return $this->hasMany(VictimScore::class);
    }
}
