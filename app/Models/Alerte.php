<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alerte extends Model
{
    use HasFactory;


    protected $fillable = [
        'idUser',
        'details',
        'mots_cles',
        'localites',
        'sources',
        'natures',
        'procedures',
        'portees',
        'financements',
        'montant_min',
        'mpme_seulement',
        'domaine_activity',
        'marches',
        'ac',
        'dateDebut',
        'abonnement_id',
        'stop',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'idUser');  // 'user_id' est la clé étrangère dans la table 'alertes'
    }
}
