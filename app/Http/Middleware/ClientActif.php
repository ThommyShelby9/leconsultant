<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Coupe la session d'un client désactivé par l'équipe (isActif = 0). */
class ClientActif
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('web')->user();
        if ($user && (int) ($user->isActif ?? 1) === 0) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            return redirect()->route('login')->with('error', 'Votre compte a été désactivé. Contactez-nous pour plus d\'informations.');
        }
        return $next($request);
    }
}
