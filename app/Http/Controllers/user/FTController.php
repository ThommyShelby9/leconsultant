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
use App\Models\User;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Support\QrCode;

class FTController extends Controller
{

    function exemple(){
        $data = [
            'title' => 'Welcome to Tutsmake.com',
            'date' => date('m/d/Y')
        ];

        //$pdf = PDF::loadHTML('component.testPDF', $data);
        $pdf = PDF::loadHTML(View::make('component.ticketFormation',['infos'=>$data] ));

        return $pdf->stream();

        return "ok";
        //$data= DB::table('users')->get();

        //$pdf = Pdf::loadView('component.ticketFormation', ['infos'=>$data] );

        //return $pdf->download('invoice.pdf');

        $pdf = PDF::loadView('component.ticketFormation');

        return $pdf->download('demo.pdf');
        return $pdf->stream();

        return view('component.ticketFormation');
    }

    function mesFormations(){
        //Mes formations
        $mf = DB::table('formationtickets')
        ->join('formations', 'formationtickets.formation_id', 'formations.id')
        ->where('user_id', Auth::user()->id)
        ->orderBy('formationtickets.id', 'desc')
        ->get(['formationtickets.*', 'formations.titre', 'formations.prix', 'formations.imageForm','formations.firstDate']);

        return view('userView.account.mesFormations',['mesformations'=>$mf] );

        //return view('bru.formation',['mesformations'=>$mf]);

    }



    function DownTicket(Request $req){
        $req->validate([
            'id'=>['required', 'numeric'],
            'trans'=>['required'],
        ]);

        $info = DB::table('formationtickets')
            ->join('users', 'users.id', 'formationtickets.user_id')
            ->join('formations', 'formations.id', 'formationtickets.formation_id')
            ->where('formationtickets.id', $req['id'] )
            ->where('formationtickets.idTransaction',$req['trans'])
            ->where('formationtickets.user_id', Auth::id()) // ticket du client connecté seulement
            ->get(['formationtickets.idTransaction', 'formationtickets.dateTicket', 'nomSociete', 'nom', 'prenoms', 'email', 'typeActor', 'formations.titre', 'formations.confName', 'formations.lieu', 'formations.firstDate']);

        abort_if($info->isEmpty(), 404);
        // Nom de fichier sans caractère de chemin (la valeur vient du formulaire).
        $chemin = 'codes-qr/' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $req['trans']) . '.svg';
        QrCode::size(300)->generate((string) $req['trans'], public_path($chemin));

        // L'instance PDF avec la vue resources/views/posts/show.blade.php
        $pdf = PDF::loadHTML(View::make('component.ticketFormation', ['infos'=>$info , 'chemin'=>$chemin ] ));


        return $pdf->stream();

        //return $pdf->download("ticket-lecons-".$req['trans']."form828-drwt.pdf");
    }
}
