<?php

use Livewire\Component;
use App\Models\BusinessLocation;
use App\Models\ProductVariant;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    public $fecha;
    public $busqueda = '';
    public $items = [];
    public $pagos = [
        ['metodo_pago' => 'yape', 'monto' => null],
    ];

    public function mount()
    {
        $this->autorizar();

        // por defecto, ayer
        $this->fecha = now()->subDay()->toDateString();
    }

    // solo dueño o admin; se revisa en cada acción, no solo al entrar
    protected function autorizar(): void
    {
        abort_unless(auth()->user()->esDuenoOAdmin(), 403);
    }

    // el producto debe ser de la tienda activa
    protected function esDeEstaTienda($variant): bool
    {
        return $variant
            && $variant->product
            && (int) $variant->product->business_location_id === (int) session('sede_activa_id');
    }

    public function agregarItem($variantId)
    {
        $this->autorizar();

        $variant = ProductVariant::with('product', 'size')->find($variantId);

        if (!$this->esDeEstaTienda($variant)) {
            return;
        }

        $this->busqueda = '';

        if ($variant->stock <= 0) {
            session()->flash('error', 'No hay stock disponible de ese producto.');
            return;
        }

        foreach ($this->items as $index => $item) {
            if ($item['variant_id'] == $variantId) {
                if ($item['cantidad'] + 1 > $variant->stock) {
                    session()->flash('error', "Solo hay {$variant->stock} unidad(es) en stock.");
                    return;
                }

                $this->items[$index]['cantidad']++;
                return;
            }
        }

        $this->items[] = [
            'variant_id' => $variant->id,
            'nombre' => $variant->product->nombre,
            'talla' => $variant->size->valor,
            'color' => $variant->color,
            'precio_venta' => $variant->precio_venta,
            'cantidad' => 1,
        ];
    }

    public function quitarItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function updatedItems($value, $key)
    {
        if (str_ends_with($key, '.cantidad')) {
            $index = explode('.', $key)[0];

            if (!isset($this->items[$index])) {
                return;
            }

            $stockReal = ProductVariant::find($this->items[$index]['variant_id'])->stock;

            if ($this->items[$index]['cantidad'] > $stockReal) {
                $this->items[$index]['cantidad'] = $stockReal;
                session()->flash('error', "Solo hay {$stockReal} unidad(es) en stock.");
            }

            if ($this->items[$index]['cantidad'] < 1) {
                $this->items[$index]['cantidad'] = 1;
            }
        }
    }

    public function agregarPago()
    {
        $this->pagos[] = ['metodo_pago' => 'yape', 'monto' => null];
    }

    public function quitarPago($index)
    {
        unset($this->pagos[$index]);
        $this->pagos = array_values($this->pagos);

        if (empty($this->pagos)) {
            $this->pagos = [['metodo_pago' => 'yape', 'monto' => null]];
        }
    }

    // llena el monto que falta para llegar al total
    public function completarMonto($index)
    {
        $sumaOtros = collect($this->pagos)
            ->reject(fn($p, $i) => $i === $index)
            ->sum(fn($p) => (float) ($p['monto'] ?? 0));

        $this->pagos[$index]['monto'] = max(0, round($this->total - $sumaOtros, 2));
    }

    public function getTotalProperty()
    {
        return collect($this->items)->sum(fn($item) => $item['precio_venta'] * $item['cantidad']);
    }

    public function getTotalPagadoProperty()
    {
        return collect($this->pagos)->sum(fn($pago) => (float) ($pago['monto'] ?? 0));
    }

    public function guardarVenta()
    {
        $this->autorizar();

        $this->validate([
            'fecha' => 'required|date|before:today',
        ], [
            'fecha.required' => 'Elige la fecha de la venta.',
            'fecha.date' => 'La fecha no es válida.',
            'fecha.before' => 'Aquí solo se registran ventas de días anteriores. Las de hoy van en Ventas.',
        ]);

        if (empty($this->items)) {
            session()->flash('error', 'Agrega al menos un producto.');
            return;
        }

        // montos vacíos cuentan como 0
        $this->pagos = collect($this->pagos)->map(function ($pago) {
            $pago['monto'] = (float) ($pago['monto'] ?? 0);
            return $pago;
        })->toArray();

        if (round($this->totalPagado, 2) !== round($this->total, 2)) {
            session()->flash('error', 'La suma de los pagos no coincide con el total de la venta.');
            return;
        }

        $sedeId = session('sede_activa_id');
        $negocio = BusinessLocation::find($sedeId)?->business;

        if (!$negocio) {
            session()->flash('error', 'No se encontró el negocio de la tienda activa.');
            return;
        }

        foreach ($this->items as $item) {
            $variant = ProductVariant::with('product')->find($item['variant_id']);

            if (!$this->esDeEstaTienda($variant)) {
                session()->flash('error', "{$item['nombre']} no pertenece a esta tienda.");
                return;
            }

            if ($variant->stock < $item['cantidad']) {
                session()->flash('error', "Ya no hay stock suficiente de {$item['nombre']}.");
                return;
            }
        }

        $discriminaIgv = $negocio->discriminaIgv();

        $itemsCalculados = collect($this->items)->map(function ($item) use ($discriminaIgv) {
            $importe = $item['precio_venta'] * $item['cantidad'];

            if ($discriminaIgv) {
                $valorVenta = round($importe / 1.18, 2);
                $igv = round($importe - $valorVenta, 2);
            } else {
                $valorVenta = $importe;
                $igv = 0;
            }

            return array_merge($item, [
                'valor_venta' => $valorVenta,
                'igv' => $igv,
                'subtotal' => $importe,
            ]);
        });

        DB::transaction(function () use ($itemsCalculados, $sedeId) {
            $voucher = Voucher::create([
                'business_location_id' => $sedeId,
                'cashier_shift_id' => null,      // no entra en ninguna caja
                'customer_id' => null,
                'tipo_comprobante' => 'ticket',  // las ventas anteriores son solo registro interno
                'estado' => null,
                'subtotal' => $itemsCalculados->sum('valor_venta'),
                'igv_total' => $itemsCalculados->sum('igv'),
                'total' => $this->total,
                'fecha' => $this->fecha,
            ]);

            foreach ($itemsCalculados as $item) {
                $voucher->items()->create([
                    'product_variant_id' => $item['variant_id'],
                    'cantidad' => $item['cantidad'],
                    'precio_venta' => $item['precio_venta'],
                    'valor_venta' => $item['valor_venta'],
                    'igv' => $item['igv'],
                    'subtotal' => $item['subtotal'],
                ]);

                ProductVariant::where('id', $item['variant_id'])->decrement('stock', $item['cantidad']);
            }

            foreach ($this->pagos as $pago) {
                $voucher->payments()->create([
                    'metodo_pago' => $pago['metodo_pago'],
                    'monto' => $pago['monto'],
                ]);
            }
        });

        $fechaGuardada = \Carbon\Carbon::parse($this->fecha)->format('d/m/Y');

        // la fecha se queda para seguir cargando ventas del mismo día
        $this->items = [];
        $this->busqueda = '';
        $this->pagos = [['metodo_pago' => 'yape', 'monto' => null]];

        session()->flash('ok', "Venta registrada con fecha {$fechaGuardada}.");
    }

    public function render()
    {
        $sedeId = session('sede_activa_id');
        $texto = trim($this->busqueda);

        // resultados del buscador: solo productos de ESTA tienda
        $resultados = collect();

        if (mb_strlen($texto) >= 2) {
            $query = ProductVariant::with('product', 'size')
                ->whereHas('product', fn($q) => $q->where('business_location_id', $sedeId));

            foreach (preg_split('/\s+/', $texto, -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
                $query->where(function ($q) use ($palabra) {
                    $q->whereHas('product', fn($qq) => $qq->where('nombre', 'like', "%{$palabra}%"))
                        ->orWhere('color', 'like', "%{$palabra}%")
                        ->orWhereHas('size', fn($qq) => $qq->where('valor', 'like', "%{$palabra}%"));
                });
            }

            $resultados = $query->limit(50)->get();
        }

        // cuántas ventas ya hay ese día (para no duplicar)
        $resumenDia = null;

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->fecha)) {
            $resumenDia = Voucher::where('business_location_id', $sedeId)
                ->whereDate('fecha', $this->fecha)
                ->where(function ($q) {
                    $q->whereNull('estado')->orWhere('estado', '!=', 'anulado');
                })
                ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total')
                ->first();
        }

        return $this->view([
            'resultados' => $resultados,
            'resumenDia' => $resumenDia,
            'fechaMaxima' => now()->subDay()->toDateString(),
        ]);
    }
};