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
        ]);
    }

    public function toggle($id)
    {
        $a = Alerte::where('idUser', Auth::id())->findOrFail($id);
        $a->update(['stop' => !$a->stop]);
        return back()->with('success', $a->stop ? 'Alerte mise en pause.' : 'Alerte réactivée.');
    }

    public function destroy($id)
    {
        Alerte::where('idUser', Auth::id())->findOrFail($id)->delete();
        return back()->with('success', 'Alerte supprimée.');
    }
}
