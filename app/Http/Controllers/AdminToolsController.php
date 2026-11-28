<?php

namespace App\Http\Controllers;

use App\Models\Localite;
use App\Models\Pack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Pages ajoutées par la refonte de l'administration (novembre 2026). */
class AdminToolsController extends Controller
{
    // ── Mon mot de passe (tout collaborateur) ──
    public function password()
    {
        return view('adminView.password');
    }

    public function savePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:10', 'regex:/[a-zA-Z]/', 'regex:/[0-9]/', 'confirmed'],
        ], ['password.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.']);
        $admin = Auth::guard('admin')->user();
        if (!Hash::check($data['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);
        }
        $admin->forceFill(['password' => Hash::make($data['password'])])->save();
        return back()->with('msg-success', 'Votre mot de passe a été modifié.');
    }

    // ── Paiements (tous les droits) ──
    public function paiements(Request $request)
    {
        $rows = DB::table('payment_transactions')->leftJoin('users', 'users.id', '=', 'payment_transactions.user_id')
            ->when($request->status, fn ($q, $v) => $q->where('payment_transactions.status', $v))
            ->when($request->type, fn ($q, $v) => $q->where('payment_transactions.type', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('users.email', 'like', "%{$v}%")->orWhere('payment_transactions.reference', 'like', "%{$v}%")))
            ->orderByDesc('payment_transactions.created_at')
            ->select(['payment_transactions.*', 'users.email', 'users.nom', 'users.prenoms', 'users.nomSociete'])
            ->paginate(30)->withQueryString();
        $total = DB::table('payment_transactions')->where('status', 'COMPLETED')->where('completed_at', '>=', now()->startOfMonth())->sum('amount');
        return view('adminView.paiements.index', ['rows' => $rows, 'totalMois' => $total]);
    }

    // ── Clients : activation / désactivation (tous les droits) ──
    public function toggleClient($id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        abort_unless($user, 404);
        $actif = (int) $user->isActif === 1 ? 0 : 1;
        DB::table('users')->where('id', $id)->update(['isActif' => $actif, 'updated_at' => now()]);
        return back()->with('msg-success', $actif ? 'Client réactivé.' : 'Client désactivé : il ne peut plus se connecter ni recevoir d\'alertes.');
    }

    // ── Zones (rédacteur) ──
    public function zones()
    {
        return view('adminView.zones.index', ['zones' => Localite::orderBy('ordre')->orderBy('nom')->get()]);
    }

    public function saveZone(Request $request)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:localites,id'],
            'nom' => ['required', 'string', 'max:120', Rule::unique('localites', 'nom')->ignore($request->id)],
            'type' => ['required', 'in:departement,commune'],
            'ordre' => ['nullable', 'integer', 'min:0'],
        ]);
        Localite::updateOrCreate(['id' => $data['id'] ?? null], ['nom' => $data['nom'], 'type' => $data['type'], 'ordre' => $data['ordre'] ?? 0]);
        return redirect()->route('admin.zone.list')->with('msg-success', 'Zone enregistrée.');
    }

    public function toggleZone($id)
    {
        $z = Localite::findOrFail($id);
        $z->update(['actif' => !$z->actif]);
        return back()->with('msg-success', $z->actif ? 'Zone réactivée.' : 'Zone masquée (les offres et alertes existantes la conservent).');
    }

    // ── Formules et durées (tous les droits) ──
    public function savePack(Request $request)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:packs,id'],
            'titre' => ['required', 'string', 'max:40'],
            'prix' => ['required', 'integer', 'min:100'],
            'max_alertes' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'payant' => ['nullable', 'boolean'],
        ]);
        Pack::updateOrCreate(['id' => $data['id'] ?? null], [
            'titre' => $data['titre'], 'prix' => $data['prix'], 'max_alertes' => $data['max_alertes'] ?? null,
            'payant' => (bool) ($data['payant'] ?? false), 'nombre' => 1, 'modalite' => 'Mois',
        ]);
        return redirect()->route('admin.pack.list')->with('msg-success', 'Formule enregistrée.');
    }

    public function saveDurees(Request $request)
    {
        $data = $request->validate([
            'durees' => ['required', 'array'],
            'durees.*.remise' => ['required', 'integer', 'min:0', 'max:90'],
            'durees.*.actif' => ['nullable', 'boolean'],
        ]);
        foreach ($data['durees'] as $mois => $d) {
            DB::table('pack_durees')->where('mois', (int) $mois)->update(['remise' => (int) $d['remise'], 'actif' => (bool) ($d['actif'] ?? false), 'updated_at' => now()]);
        }
        DB::table('pack_durees')->where('mois', 1)->update(['actif' => true]); // 1 mois toujours proposé
        return redirect()->route('admin.pack.list')->with('msg-success', 'Durées et remises enregistrées.');
    }
}
