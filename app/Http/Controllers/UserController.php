<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\URL;


use App\Models\User;

class UserController extends Controller
{


    public  $public_key= "85abcb60ae8311ecb9755de712bc9e4f";
    public $private_key = "tpk_85abf271ae8311ecb9755de712bc9e4f";
    public $secret= "tsk_85abf272ae8311ecb9755de712bc9e4f";


    function store(){

        $userPhys = DB::table('users')->where('typeActor',1)->get();
        $userMor = DB::table('users')->where('typeActor',2)->get();


        return view('adminView.clients.list',['userMor'=>$userMor , 'userPhys'=>$userPhys]);
    }



    public function verify(Request $request, $email)
    {
        $user = User::where('email', $email)->first();
    
        if (!$user || !$request->hasValidSignature()) {
            abort(404);
        }
    
        $user->update([
            'email_verified_at' => now(),
        ]);
    
        return redirect()->route('login')->with('success', 'Votre compte a été activé avec succès. Vous pouvez maintenant vous connecter.');
    }
    

}
