<?php

namespace App\Http\Controllers;

use App\Contracts\Invernadero\ZonasRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ElegirZonaController extends Controller
{
    /**
     * Cambia la zona que se consulta y vuelve a la pantalla anterior.
     */
    public function __invoke(Request $request, ZonasRepository $zonas): RedirectResponse
    {
        $datos = $request->validate(['zona' => ['required', 'integer']]);

        $zonas->elegir((string) $datos['zona']);

        return back();
    }
}
