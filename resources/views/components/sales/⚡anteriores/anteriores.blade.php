<div class="container py-4">

    @if (session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <h2 class="h4 fw-bold mb-1">Ventas anteriores</h2>
    <p class="text-muted small mb-3">
        Para cargar ventas de días pasados. Se guardan como ticket con la fecha que elijas, descuentan stock
        y <strong>no entran en la caja de hoy</strong>.
    </p>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small mb-1">Fecha de la venta</label>
                    <input type="date" wire:model.live="fecha" max="{{ $fechaMaxima }}"
                        class="form-control form-control-sm">
                    @error('fecha')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12 col-md-8">
                    @if ($resumenDia && $resumenDia->cantidad > 0)
                        <div class="alert alert-warning py-2 mb-0 small">
                            Ese día ya hay <strong>{{ $resumenDia->cantidad }}</strong>
                            {{ $resumenDia->cantidad == 1 ? 'venta registrada' : 'ventas registradas' }}
                            por <strong>S/ {{ number_format($resumenDia->total, 2) }}</strong>.
                            Revisa para no duplicar.
                        </div>
                    @elseif ($resumenDia)
                        <div class="small text-muted">Ese día todavía no tiene ventas registradas.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Buscador de productos --}}
    <div class="position-relative mb-3">
        <input type="text" wire:model.live.debounce.300ms="busqueda" class="form-control"
            placeholder="Busca por nombre, color o talla..." autocomplete="off"
            onkeydown="if(event.key === 'Enter'){ event.preventDefault(); return false; }">

        @if ($resultados->isNotEmpty())
            <div class="list-group position-absolute w-100 shadow"
                style="z-index: 10; max-height: 320px; overflow-y: auto;">
                @foreach ($resultados as $variant)
                    <button type="button" wire:key="res-{{ $variant->id }}"
                        wire:click="agregarItem({{ $variant->id }})"
                        class="list-group-item list-group-item-action d-flex justify-content-between">
                        <span>{{ $variant->product->nombre }} — {{ $variant->color }} —
                            {{ $variant->size->valor }}</span>
                        <span class="text-muted small">Stock: {{ $variant->stock }} · S/
                            {{ number_format($variant->precio_venta, 2) }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    @if (count($items) > 0)
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Talla</th>
                        <th>Color</th>
                        <th style="width:90px">Cant.</th>
                        <th style="width:110px">Precio</th>
                        <th style="width:100px">Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $index => $item)
                        <tr wire:key="item-{{ $item['variant_id'] }}">
                            <td>{{ $item['nombre'] }}</td>
                            <td>{{ $item['talla'] }}</td>
                            <td>{{ $item['color'] }}</td>
                            <td>
                                <input type="number" min="1" inputmode="numeric"
                                    wire:model.live="items.{{ $index }}.cantidad"
                                    class="form-control form-control-sm">
                            </td>
                            <td>
                                <input type="number" step="0.01" inputmode="decimal"
                                    wire:model.live="items.{{ $index }}.precio_venta"
                                    class="form-control form-control-sm">
                            </td>
                            <td>S/ {{ number_format($item['precio_venta'] * $item['cantidad'], 2) }}</td>
                            <td>
                                <button wire:click="quitarItem({{ $index }})"
                                    class="btn btn-sm btn-outline-danger">×</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label small mb-0">Pagos</label>
                <button wire:click="agregarPago" class="btn btn-sm btn-primary">+ Agregar pago</button>
            </div>

            @foreach ($pagos as $index => $pago)
                <div class="row g-2 mb-1 align-items-center" wire:key="pago-{{ $index }}">
                    <div class="col-5">
                        <select wire:model="pagos.{{ $index }}.metodo_pago" class="form-select form-select-sm">
                            <option value="yape">Yape</option>
                            <option value="plin">Plin</option>
                            <option value="efectivo">Efectivo</option>
                            <option value="tarjeta">Tarjeta</option>
                        </select>
                    </div>
                    <div class="col-4">
                        <input type="number" step="0.01" inputmode="decimal"
                            wire:model.live.debounce.300ms="pagos.{{ $index }}.monto"
                            class="form-control form-control-sm" placeholder="Monto">
                    </div>
                    <div class="col-2">
                        <button wire:click="completarMonto({{ $index }})"
                            class="btn btn-sm btn-outline-primary" title="Completar con lo que falta">✓</button>
                    </div>
                    <div class="col-1">
                        <button wire:click="quitarPago({{ $index }})"
                            class="btn btn-sm btn-outline-danger">×</button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Total: S/ {{ number_format($this->total, 2) }}</h5>
                <small class="text-muted">Pagado: S/ {{ number_format($this->totalPagado, 2) }}</small>
            </div>
            <button wire:click="guardarVenta" wire:loading.attr="disabled" class="btn btn-primary">
                Guardar venta
            </button>
        </div>
    @else
        <p class="text-muted">Busca un producto para empezar a cargar la venta.</p>
    @endif

</div>