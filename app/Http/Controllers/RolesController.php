<?php

namespace App\Http\Controllers;

use App\Models\Administrateur;
use App\Models\AdminRole;
use App\Support\AdminPermissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Rôles et permissions (super administrateur uniquement, 03/12/2026) : chaque rôle est une liste de permissions décrites
 * précisément ; le tableau « qui a accès à quoi » croise les collaborateurs et les permissions.
 */
class RolesController extends Controller
{
    public function index()
    {
        return view('adminView.roles.index', [
            'roles' => AdminRole::withCount('membres')->orderBy('nom')->get(),
            'admins' => Administrateur::with('adminRole')->orderByDesc('is_super')->orderBy('name')->get(),
            'groupes' => AdminPermissions::groupes(),
        ]);
    }

    public function editer(?int $id = null)
    {
        $role = $id ? AdminRole::with('membres')->findOrFail($id) : new AdminRole(['permissions' => []]);
        return view('adminView.roles.editer', ['role' => $role, 'groupes' => AdminPermissions::groupes()]);
    }

    public function enregistrer(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $d = $request->validate([
            'nom' => ['required', 'string', 'max:80', Rule::unique('admin_roles', 'nom')->ignore($id)],
            'description' => 'nullable|string|max:255',
            'permissions' => 'array', 'permissions.*' => [Rule::in(array_keys(AdminPermissions::LISTE))],
        ]);
        $role = $id ? AdminRole::findOrFail($id) : new AdminRole();
        $role->fill(['nom' => $d['nom'], 'description' => $d['description'] ?? null, 'permissions' => array_values(array_unique($d['permissions'] ?? []))])->save();
        return redirect()->route('admin.roles.index')->with('msg-success', "Rôle « {$role->nom} » enregistré : " . count($role->permissions) . ' permission(s). Les collaborateurs concernés ont leurs nouveaux accès immédiatement.');
    }

    public function supprimer(int $id)
    {
        $role = AdminRole::withCount('membres')->findOrFail($id);
        if ($role->membres_count) {
            return back()->with('msg-error', "Ce rôle est attribué à {$role->membres_count} collaborateur(s) : changez d'abord leur rôle.");
        }
        $role->delete();
        return redirect()->route('admin.roles.index')->with('msg-success', 'Rôle supprimé.');
    }
}
