<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Rôle d'un collaborateur de l'administration : un nom et une liste de permissions (App\Support\AdminPermissions). */
class AdminRole extends Model
{
    protected $table = 'admin_roles';
    protected $fillable = ['nom', 'description', 'permissions'];
    protected $casts = ['permissions' => 'array'];

    public function membres()
    {
        return $this->hasMany(Administrateur::class, 'admin_role_id');
    }
}
