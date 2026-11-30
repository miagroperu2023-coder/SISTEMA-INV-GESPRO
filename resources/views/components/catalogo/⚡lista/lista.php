<?php

use Livewire\Component;
use Livewire\Attributes\Locked;
use App\Models\BusinessLocation;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    // la tienda y la semilla no se pueden modificar desde el navegador
    #[Locked]
    public $sedeId;

    #[Locked]
    public $semilla;

    public $buscar = '';
    public $categoriaId = null;
    public $elegidoId = null;
    public $cantidad = 6;
    public $mostrarSugerencias = false;
    public $detalleId = null;

    public function mount($sedeId)
    {
        $this->sedeId = $sedeId;

        // orden aleatorio que se mantiene igual mientras la persona hace scroll
        $this->semilla = random_int(1, 999999);
    }

    // productos que se pueden mostrar: activos, marcados para el catálogo y con stock
    protected function visibles()
    {
        return Product::withoutGlobalScopes()
            ->where('business_location_id', $this->sedeId)
            ->where('estado', 'ACTIVO')
            ->where('mostrar_en_catalogo', true)
            ->whereHas('variants', fn($q) => $q->where('estado', 'ACTIVO')->where('stock', '>', 0));
    }

    protected function relaciones(): array
    {
        return [
            'images',
            'variants' => fn($q) => $q->where('estado', 'ACTIVO')->where('stock', '>', 0)->with('size'),
        ];
    }

    // cada palabra debe coincidir con el nombre, la categoría, el color o la talla
    protected function aplicarBusqueda($query, string $busqueda)
    {
        $palabras = preg_split('/\s+/', $busqueda, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($palabras as $palabra) {
            $like = "%{$palabra}%";

            $query->where(function ($q) use ($like) {
                $q->where('nombre', 'like', $like)
                    ->orWhereIn('category_id', DB::table('categories')->select('id')->where('nombre', 'like', $like))
                    ->orWhereHas('variants', function ($v) use ($like) {
                        $v->where('estado', 'ACTIVO')
                            ->where('stock', '>', 0)
                            ->where(function ($vv) use ($like) {
                                $vv->where('color', 'like', $like)
                                    ->orWhereHas('size', fn($s) => $s->where('valor', 'like', $like));
                            });
                    });
            });
        }

        return $query;
    }

    protected function esInicio(): bool
    {
        return trim($this->buscar) === '' && !$this->categoriaId && !$this->elegidoId;
    }

    // inicio: 6 productos; búsqueda o categoría: 5
    protected function reiniciarCantidad(): void
    {
        $this->cantidad = $this->esInicio() ? 6 : 5;
    }

    // se dispara al escribir en el buscador
    public function updatedBuscar()
    {
        $this->categoriaId = null;
        $this->elegidoId = null;
        $this->mostrarSugerencias = mb_strlen(trim($this->buscar)) >= 2;
        $this->reiniciarCantidad();
    }

    public function seleccionarCategoria($categoriaId)
    {
        $this->buscar = '';
        $this->elegidoId = null;
        $this->mostrarSugerencias = false;
        $this->categoriaId = $categoriaId ? (int) $categoriaId : null;
        $this->reiniciarCantidad();
    }

    // al elegir una sugerencia se muestra solo ese producto
    public function elegirSugerencia($productoId)
    {
        $producto = $this->visibles()->whereKey($productoId)->first();

        if ($producto) {
            $this->buscar = $producto->nombre;
            $this->categoriaId = null;
            $this->elegidoId = $producto->id;
            $this->reiniciarCantidad();
        }

        $this->mostrarSugerencias = false;
    }

    public function cerrarSugerencias()
    {
        $this->mostrarSugerencias = false;
    }

    public function limpiar()
    {
        $this->buscar = '';
        $this->categoriaId = null;
        $this->elegidoId = null;
        $this->mostrarSugerencias = false;
        $this->cantidad = 6;
    }

    // scroll infinito: cada vez que llegas al final, trae 5 más
    public function cargarMas()
    {
        $this->cantidad = min((int) $this->cantidad + 5, 200);
    }

    public function abrirDetalle($productoId)
    {
        $this->mostrarSugerencias = false;
        $this->detalleId = $this->visibles()->whereKey($productoId)->exists() ? (int) $productoId : null;
    }

    public function cerrarDetalle()
    {
        $this->detalleId = null;
    }

    public function render()
    {
        $sede = BusinessLocation::with('business')->find($this->sedeId);

        // si apagan el catálogo o suspenden el negocio mientras alguien lo mira, deja de mostrarse
        abort_unless(
            $sede && $sede->estado === 'ACTIVO' && $sede->catalogo_activo
                && $sede->business->catalogo_habilitado
                && $sede->business->estado_suscripcion !== 'SUSPENDIDO',
            404
        );

        $busqueda = trim($this->buscar);
        $limite = max(1, min((int) $this->cantidad, 200));

        $base = $this->visibles();

        if ($this->elegidoId) {
            $base->whereKey($this->elegidoId);
        } elseif ($busqueda !== '') {
            $this->aplicarBusqueda($base, $busqueda);
        } elseif ($this->categoriaId) {
            $base->where('category_id', (int) $this->categoriaId);
        }

        $total = (clone $base)->count();

        $consulta = (clone $base)->with($this->relaciones());

        if ($this->esInicio()) {
            $consulta->orderByRaw('RAND(' . (int) $this->semilla . ')');
        } else {
            $consulta->orderByDesc('id');
        }

        // se pide uno más para saber si todavía quedan productos por cargar
        $lista = $consulta->take($limite + 1)->get();
        $hayMas = $lista->count() > $limite;
        $productos = $lista->take($limite);

        // categorías que tienen al menos un producto visible
        $categoriaIds = $this->visibles()->whereNotNull('category_id')->distinct()->pluck('category_id');
        $categorias = Category::withoutGlobalScopes()
            ->whereIn('id', $categoriaIds)
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        // sugerencias mientras se escribe
        $sugerencias = collect();

        if ($this->mostrarSugerencias && mb_strlen($busqueda) >= 2) {
            $sugerencias = $this->aplicarBusqueda($this->visibles(), $busqueda)
                ->orderBy('nombre')
                ->take(5)
                ->get(['id', 'nombre']);
        }

        $detalle = $this->detalleId
            ? $this->visibles()->with($this->relaciones())->whereKey($this->detalleId)->first()
            : null;

        return $this->view([
            'sede' => $sede,
            'whatsapp' => $sede->numeroWhatsapp(),
            'productos' => $productos,
            'hayMas' => $hayMas,
            'total' => $total,
            'categorias' => $categorias,
            'sugerencias' => $sugerencias,
            'detalle' => $detalle,
            'esInicio' => $this->esInicio(),
        ]);
    }
};
