<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccesorioCategoria extends Model
{
    use HasFactory;

    protected $table = 'accesorio_categorias';

    protected $fillable = [
        'nombre',
    ];
}
