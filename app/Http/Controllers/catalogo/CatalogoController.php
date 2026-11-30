<?php

namespace App\Http\Controllers\catalogo;

use App\Http\Controllers\Controller;
use App\Models\BusinessLocation;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{
    //
    public function show(string $slug)
    {
        $sede = BusinessLocation::with('business')
            ->where('slug', $slug)
            ->where('estado', 'ACTIVO')
            ->firstOrFail();

        $negocio = $sede->business;

        // apagado, no habilitado o negocio suspendido: se comporta como si no existiera
        if (
            !$sede->catalogo_activo
            || !$negocio->catalogo_habilitado
            || $negocio->estado_suscripcion === 'SUSPENDIDO'
        ) {
            abort(404);
        }

        // sin sesión no hay filtro automático por sede: se filtra de forma explícita
        $productos = Product::withoutGlobalScopes()
            ->where('business_location_id', $sede->id)
            ->where('estado', 'ACTIVO')
            ->where('mostrar_en_catalogo', true)
            ->with([
                'images',
                'variants' => fn($q) => $q->where('estado', 'ACTIVO')
                    ->where('stock', '>', 0)
                    ->with('size'),
            ])
            ->get()
            ->filter(fn($p) => $p->variants->isNotEmpty())
            ->values();

            dd($productos);

        return view('catalogo.show', [
            'sede' => $sede,
            'productos' => $productos,
            'whatsapp' => $sede->numeroWhatsapp(),
        ]);
    }
}
