<?php

namespace App\Http\Middleware;

use App\Support\AdminPermissions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Administration : coupe la session d'un collaborateur bloqué, puis vérifie que son rôle donne la permission requise
 * par la page (App\Support\AdminPermissions::ROUTES, liste centrale). Une page absente de la liste est réservée au super
 * administrateur. Appliqué à toutes les routes de l'administration.
 */
class AdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin) {
            return $next($request);
        }
        if ((int) $admin->isActif !== 1) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            return redirect()->route('admin.login')->with('error', 'Votre accès à l\'administration a été suspendu.');
        }
        $perm = AdminPermissions::pourRoute($request->route()?->getName());
        if ($perm === false && !$admin->is_super) {
            abort(403, 'Cette page est réservée au super administrateur.');
        }
        if (is_string($perm) && !$admin->peut($perm)) {
            abort(403, 'Votre rôle ne donne pas accès à cette page (' . (AdminPermissions::LISTE[$perm][1] ?? $perm) . ').');
        }
        return $next($request);
    }

    /** Pour les vues : le collaborateur a-t-il l'une de ces permissions ? */
    public static function can(?object $admin, array $perms): bool
    {
        return $admin && ($admin->is_super || ($perms && $admin->peut(...$perms)));
    }
}
