<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Administrateur extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'isActif'
    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function adminRole()
    {
        return $this->belongsTo(\App\Models\AdminRole::class, 'admin_role_id');
    }

    /** Permissions du collaborateur (toutes pour le super administrateur). @return string[] */
    public function permissions(): array
    {
        if ($this->is_super) {
            return array_keys(\App\Support\AdminPermissions::LISTE);
        }
        return array_values(array_intersect((array) ($this->adminRole?->permissions ?? []), array_keys(\App\Support\AdminPermissions::LISTE)));
    }

    /** A au moins une des permissions données. */
    public function peut(string ...$perms): bool
    {
        return $this->is_super || (bool) array_intersect($perms, $this->permissions());
    }
}
