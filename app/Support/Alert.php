<?php

namespace App\Support;

/**
 * Remplace realrashid/sweet-alert (abandonné pour Laravel 11+) avec la même syntaxe :
 * Alert::success('Titre', 'Texte'), error, warning, info. Le message est affiché une fois par
 * resources/views/includes/flash.blade.php.
 */
class Alert
{
    public static function __callStatic(string $type, array $args): void
    {
        $type = in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info';
        session()->flash('alert', ['type' => $type, 'title' => (string) ($args[0] ?? ''), 'text' => (string) ($args[1] ?? '')]);
    }
}
