<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\PaymentFinalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentCallbackController extends Controller
{
    public function __construct(private PaymentFinalizer $finalizer) {}

    /**
     * Rappel serveur à serveur de PayPlus (POST JSON). Le contenu reçu n'est jamais cru : le statut est
     * redemandé à PayPlus par PaymentFinalizer, qui active une seule fois.
     */
    public function handleCallback(Request $request, $type, $transactionId)
    {
        $tx = PaymentTransaction::find($transactionId);
        if (!$tx || $tx->type !== $type) {
            return response()->json(['status' => 'error', 'message' => 'Transaction inconnue'], 404);
        }
        Log::info('Rappel PayPlus reçu', ['transaction' => $tx->id, 'ip' => $request->ip()]);
        $status = $this->finalizer->verifyAndActivate($tx);
        return response()->json(['status' => 'ok', 'transaction_status' => $status]);
    }

    /** Page d'attente au retour de PayPlus : seulement pour le titulaire de la transaction. */
    public function waitingPage($transactionId)
    {
        $tx = $this->ownTransaction($transactionId);
        if (!$tx) {
            return redirect()->route('moncompte')->with('error', 'Transaction introuvable.');
        }
        $status = $this->finalizer->verifyAndActivate($tx);
        if ($status === 'COMPLETED') {
            return redirect()->to($this->successUrl($tx))->with('success', $tx->type === 'subscription'
                ? 'Paiement reçu : votre abonnement est actif et vos alertes sont en service.'
                : 'Paiement reçu : votre ticket de formation est disponible.');
        }
        return view('payment.waiting', ['transaction' => $tx->fresh(), 'status' => $status]);
    }

    /** Vérification périodique depuis la page d'attente (JSON). */
    public function checkStatus($transactionId)
    {
        $tx = $this->ownTransaction($transactionId);
        if (!$tx) {
            return response()->json(['success' => false, 'message' => 'Transaction introuvable'], 404);
        }
        $status = $this->finalizer->verifyAndActivate($tx);
        return response()->json(['success' => true, 'status' => $status,
            'redirect' => $status === 'COMPLETED' ? $this->successUrl($tx) : null]);
    }

    private function ownTransaction($id): ?PaymentTransaction
    {
        $tx = PaymentTransaction::find($id);
        return $tx && auth()->check() && (int) $tx->user_id === (int) auth()->id() ? $tx : null;
    }

    private function successUrl(PaymentTransaction $tx): string
    {
        return $tx->type === 'subscription' ? route('mes-alertes') : route('mesFormations');
    }
}
