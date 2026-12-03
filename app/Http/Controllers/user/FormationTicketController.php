<?php

namespace App\Http\Controllers\user;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

use App\Models\Formationticket;
use App\Models\Formation;
use App\Models\User;
use App\Services\PaymentService;
use App\Support\Alert;

use Barryvdh\DomPDF\Facade\Pdf;



class FormationTicketController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }



    /**
     * Initier le paiement d'une formation avec PayPlus
     */
    public function initiateFormationPayment(Request $request, $formationId)
    {
        try {
            // Valider les données
            $request->validate([
                'phone' => ['required', 'string', 'max:20', \App\Support\Telephone::regle()],
            ]);

            // Récupérer la formation
            $formation = Formation::find($formationId);

            if (!$formation) {
                Alert::error('Erreur', 'Formation introuvable');
                return redirect()->back();
            }

            // Montant de la formation
            $amount = $formation->prix;

            // Initier le paiement via PayPlus
            $result = $this->paymentService->initiateFormationPayment(
                Auth::user()->id,
                $amount,
                $request->input('phone'),
                $formationId
            );

            if ($result['success']) {
                // Rediriger vers la page PayPlus
                return redirect()->away($result['redirect_url']);
            } else {
                Alert::error('Erreur', $result['message']);
                return redirect()->back();
            }

        } catch (\Exception $e) {
            Alert::error('Erreur', 'Une erreur est survenue lors de l\'initialisation du paiement');
            return redirect()->back();
        }
    }

}
