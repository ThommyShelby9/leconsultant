{{-- Indicateur d'étapes du parcours ; $step = étape en cours (1 à 4). Le compte est sauté pour un client connecté. --}}
@php($labels = [1 => 'Votre alerte', 2 => 'Votre formule', 3 => 'Votre compte', 4 => 'Paiement'])
<ol class="stepper" aria-label="Étapes">
    @foreach ($labels as $n => $label)
        @continue($n === 3 && auth()->check() && $step !== 3)
        <li class="{{ $n < $step ? 'done' : ($n === $step ? 'current' : '') }}" @if ($n === $step) aria-current="step" @endif>{{ $label }}</li>
    @endforeach
</ol>
