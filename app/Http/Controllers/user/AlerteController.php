<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use App\Models\Alerte;
use App\Support\Subscription;
use Illuminate\Support\Facades\Auth;

/** Mes alertes : liste, mise en pause / reprise, suppression (toujours limitées aux alertes du client connecté). */
class AlerteController extends Controller
{
    public function index()
    {
        return view('userView.alerte.index', [
            'alertes' => Alerte::where('idUser', Auth::id())->orderByDesc('id')->get(),
            'active' => Subscription::active(Auth::id()),
            'max' => \App\Support\Tarifs::maxAlertes(Auth::id()),
            'fin' => \App\Support\Tarifs::finAbonnement(Auth::id()),
        ]);
    }

    public function toggle($id)
    {
        $a = Alerte::where('idUser', Auth::id())->findOrFail($id);
        $max = \App\Support\Tarifs::maxAlertes(Auth::id());
        if ($a->stop && $max !== null && Alerte::where('idUser', Auth::id())->where('stop', false)->count() >= $max) {
            return back()->with('error', "Votre formule comprend {$max} alertes actives : mettez-en une autre en pause, ou passez à l'Illimité.");
        }
        $a->update(['stop' => !$a->stop]);
        if (!$a->stop) {
            // Réactivée : les offres encore ouvertes parues pendant la pause lui seront envoyées (alertes:rattrapage).
            \Illuminate\Support\Facades\DB::table('alertes')->where('id', $a->id)->update(['rattrapage_at' => null]);
        }
        return back()->with('success', $a->stop ? 'Alerte mise en pause.' : 'Alerte réactivée.');
    }

    public function destroy($id)
    {
        Alerte::where('idUser', Auth::id())->findOrFail($id)->delete();
        return back()->with('success', 'Alerte supprimée.');
    }
}
