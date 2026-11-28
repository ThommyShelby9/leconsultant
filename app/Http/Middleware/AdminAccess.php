<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Administration (refonte, novembre 2026) : coupe la session d'un collaborateur bloqué et applique les rôles.
 * Rôles : 1 = tous les droits, 2 = rédacteur (offres et référentiels), 3 = gestion du site (services, formations).
 * Usage : ->middleware('admin.role:1,2') ; sans paramètre, seul le blocage est contrôlé.
 */
class AdminAccess
{
    public const ROLES = [1 => 'Tous les droits', 2 => 'Rédacteur', 3 => 'Gestion du site'];

    public function handle(Request $request, Closure $next, ...$roles)
    {
        $admin = Auth::guard('admin')->user();
        if ($admin && (int) $admin->isActif !== 1) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            return redirect()->route('admin.login')->with('error', 'Votre accès à l\'administration a été suspendu.');
        }
        if ($admin && $roles && (int) $admin->role !== 1 && !in_array((string) $admin->role, $roles, true)) {
            abort(403, 'Cette page est réservée à un autre rôle.');
        }
        return $next($request);
    }

    public static function can(?object $admin, array $roles): bool
    {
        return $admin && ((int) $admin->role === 1 || in_array((int) $admin->role, $roles, true));
    }
}
