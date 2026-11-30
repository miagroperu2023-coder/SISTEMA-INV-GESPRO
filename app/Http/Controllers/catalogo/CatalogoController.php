<?php

namespace App\Http\Controllers\catalogo;

use App\Http\Controllers\Controller;
use App\Models\BusinessLocation;
use App\Models\Product;
use App\Models\ProductImage;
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

        // foto para la vista previa del enlace (al compartirlo)
        $portada = ProductImage::whereIn('product_id', Product::withoutGlobalScopes()
            ->where('business_location_id', $sede->id)
            ->where('estado', 'ACTIVO')
            ->where('mostrar_en_catalogo', true)
            ->select('id'))
            ->orderBy('orden')
            ->first();

        return view('catalogo.index', [
            'sede' => $sede,
            'portada' => $portada,
        ]);
    }
}
