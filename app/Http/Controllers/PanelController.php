<?php

namespace App\Http\Controllers;

use App\Support\Permisos;
use Illuminate\Http\Request;

class PanelController
{
    public function index(Request $request)
    {
        return view('panel', [
            'usuario' => $request->user(),
            'catalogo' => Permisos::CATALOGO,
        ]);
    }
}
