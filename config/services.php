<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Brevo : clé API réservée à l'envoi des alertes ; le SMTP (MAIL_*) sert aux autres e-mails.
    'brevo' => [
        'key' => env('BREVO_API_KEY'),
    ],

    // Claude (Anthropic) : même intégration que WhatsPAY, avec une clé dédiée au Consultant (jamais partagée).
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),   // extraction des avis : rapide et économique
        'timeout' => (int) env('ANTHROPIC_TIMEOUT', 60),
        'max_appels_mois' => (int) env('ANTHROPIC_MAX_APPELS_MOIS', 150), // garde-fou : l'OCR passe toujours en premier
    ],

];
