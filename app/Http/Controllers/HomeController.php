<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\Setting;

class HomeController extends Controller
{
    public function index()
    {
        return view('pages.home', [
            'plans' => Abonnement::orderBy('prix')->get(),
            'tagline' => Setting::value('app_tagline', config('portfoliohub.tagline')),
        ]);
    }

    public function blocked()
    {
        return view('pages.blocked');
    }
}
