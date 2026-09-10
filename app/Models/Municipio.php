<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Municipio extends Model
{
    protected $fillable = ['provincia_id', 'nome'];

    public function provincia()
    {
        return $this->belongsTo(Provincia::class);
    }

    public function bairros()
    {
        return $this->hasMany(Bairro::class);
    }
}
