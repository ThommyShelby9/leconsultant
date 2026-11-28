<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Zone géographique (département ou commune), référentiel modifiable depuis l'administration. */
class Localite extends Model
{
    protected $fillable = ['nom', 'type', 'parent_id', 'ordre', 'actif'];
    protected $casts = ['actif' => 'boolean'];
}
