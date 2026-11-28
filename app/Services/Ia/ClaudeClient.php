<?php

namespace App\Services\Ia;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Appel à Claude (API Anthropic), même intégration que WhatsPAY : HTTP direct, x-api-key, anthropic-version 2023-06-01.
 * La réponse est obtenue par un outil imposé (tool_choice) : Claude remplit un objet conforme au schéma fourni, sans
 * texte libre à analyser. Chaque appel est noté dans ia_usages (suivi des coûts).
 */
class ClaudeClient
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';

    public function configured(): bool
    {
        return (string) config('services.anthropic.key') !== '';
    }

    /** Clé présente et plafond mensuel d'appels non atteint (ANTHROPIC_MAX_APPELS_MOIS, 0 = aucun appel). */
    public function disponible(): bool
    {
        $max = (int) config('services.anthropic.max_appels_mois', 150);
        return $this->configured() && $max > 0
            && DB::table('ia_usages')->where('created_at', '>=', now()->startOfMonth())->count() < $max;
    }

    /** @return array<string, mixed> les champs remplis par Claude via l'outil $tool */
    public function tool(string $usage, string $system, string $user, string $tool, string $description, array $schema, int $maxTokens = 2048): array
    {
        $key = (string) config('services.anthropic.key');
        if ($key === '') {
            throw new \RuntimeException('ANTHROPIC_API_KEY non configurée.');
        }
        $model = (string) config('services.anthropic.model');
        $response = Http::withHeaders([
            'x-api-key' => $key,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout((int) config('services.anthropic.timeout', 60))->retry(2, 2000, throw: false)->post(self::API_URL, [
            'model' => $model,
            'max_tokens' => $maxTokens,
            'system' => $system,
            'messages' => [['role' => 'user', 'content' => $user]],
            'tools' => [['name' => $tool, 'description' => $description, 'input_schema' => $schema]],
            'tool_choice' => ['type' => 'tool', 'name' => $tool],
        ]);

        DB::table('ia_usages')->insert([
            'usage' => $usage, 'modele' => $model, 'succes' => $response->successful(),
            'jetons_entree' => (int) $response->json('usage.input_tokens', 0),
            'jetons_sortie' => (int) $response->json('usage.output_tokens', 0),
            'created_at' => now(),
        ]);

        if (!$response->successful()) {
            $msg = $response->json('error.message') ?? mb_substr($response->body(), 0, 300);
            Log::warning('Claude : appel en échec', ['usage' => $usage, 'http' => $response->status(), 'message' => $msg]);
            throw new \RuntimeException('Erreur API Anthropic (HTTP ' . $response->status() . ') : ' . $msg);
        }
        foreach ((array) $response->json('content', []) as $block) {
            if (($block['type'] ?? '') === 'tool_use' && ($block['name'] ?? '') === $tool) {
                return (array) ($block['input'] ?? []);
            }
        }
        throw new \RuntimeException('Réponse de Claude sans résultat structuré.');
    }
}
