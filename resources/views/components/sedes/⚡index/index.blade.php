<div class="container py-4">

    @if (session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h4 fw-bold mb-0">Mis tiendas / sedes</h2>
        <button class="btn btn-primary" wire:click="abrirForm">+ Nueva sede</button>
    </div>

    @if ($mostrarForm)
        <div class="card mb-4">
            <div class="card-body">
                <h3 class="h6 fw-bold mb-3">Nueva sede</h3>

                <div class="mb-2">
                    <label class="form-label small">Nombre de la tienda</label>
                    <input type="text" wire:model="nombre" class="form-control form-control-sm"
                        placeholder="Ej: Tienda San Juan de Lurigancho">
                    @error('nombre')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-2">
                    <label class="form-label small">Dirección (opcional)</label>
                    <input type="text" wire:model="direccion" class="form-control form-control-sm">
                </div>

                <div class="mb-3">
                    <label class="form-label small">Teléfono (opcional)</label>
                    <input type="text" wire:model="telefono" class="form-control form-control-sm">
                </div>

                <button wire:click="guardar" class="btn btn-sm btn-primary">Guardar</button>
                <button wire:click="$set('mostrarForm', false)" class="btn btn-sm btn-link">Cancelar</button>
            </div>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Dirección</th>
                    <th>Teléfono</th>
                    <th>Cajas</th>
                    <th>Catálogo web</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sedes as $sede)
                    <tr wire:key="sede-{{ $sede->id }}">
                        <td>{{ $sede->nombre }}</td>
                        <td>{{ $sede->direccion ?? '—' }}</td>
                        <td>{{ $sede->telefono ?? '—' }}</td>
                        <td>
                            @foreach ($sede->cashiers as $caja)
                                <span class="badge bg-light text-dark border me-1">{{ $caja->nombre }}</span>
                            @endforeach
                            <button class="btn btn-sm btn-outline-secondary"
                                wire:click="abrirFormCaja({{ $sede->id }})">+ Caja</button>
                        </td>
                        <td class="text-nowrap">
                            <span class="badge {{ $sede->catalogo_activo ? 'bg-success' : 'bg-secondary' }}">
                                {{ $sede->catalogo_activo ? 'Activo' : 'Apagado' }}
                            </span>
                            <button class="btn btn-sm btn-outline-primary"
                                wire:click="abrirCatalogo({{ $sede->id }})">Configurar</button>
                            <button class="btn btn-sm btn-outline-{{ $sede->catalogo_activo ? 'danger' : 'success' }}"
                                wire:click="toggleCatalogo({{ $sede->id }})">
                                {{ $sede->catalogo_activo ? 'Apagar' : 'Encender' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted">Aún no tienes sedes.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($mostrarFormCaja)
        <div class="card mt-2" style="max-width: 500px;">
            <div class="card-body">
                <h3 class="h6 fw-bold mb-2">Nueva caja</h3>
                <div class="row g-2">
                    <div class="col-md-8">
                        <input type="text" wire:model="nombre_caja" class="form-control form-control-sm"
                            placeholder="Ej: Caja 2 - Mostrador zapatillas">
                        @error('nombre_caja')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <button wire:click="crearCaja" class="btn btn-sm btn-primary">Crear caja</button>
                        <button wire:click="$set('mostrarFormCaja', false)"
                            class="btn btn-sm btn-link">Cancelar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($sedeCatalogo)
        <div class="card mt-3" style="max-width: 600px;">
            <div class="card-body">
                <h3 class="h6 fw-bold mb-3">Catálogo web — {{ $sedeCatalogo->nombre }}</h3>

                @if (!$catalogoHabilitado)
                    <div class="alert alert-warning py-2 small">
                        El catálogo web aún no está habilitado para tu negocio. Contáctanos para activarlo.
                    </div>
                @endif

                <div class="mb-2">
                    <label class="form-label small">Enlace de esta tienda</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">{{ url('/catalogo') }}/</span>
                        <input type="text" wire:model="cat_slug" class="form-control" placeholder="tienda-norte">
                    </div>
                    @error('cat_slug')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-2">
                    <label class="form-label small">WhatsApp de esta tienda (opcional)</label>
                    <input type="text" inputmode="tel" wire:model="cat_whatsapp" class="form-control form-control-sm"
                        placeholder="Si lo dejas vacío usa el del negocio">
                    @error('cat_whatsapp')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                @php $numero = $sedeCatalogo->numeroWhatsapp(); @endphp
                <p class="small {{ $numero ? 'text-muted' : 'text-danger' }}">
                    {{ $numero
                        ? 'El botón del catálogo abrirá el chat con: +' . $numero
                        : 'Aún no hay un WhatsApp configurado: agrégalo aquí o en "Negocio" para que aparezca el botón.' }}
                </p>

                <button wire:click="guardarCatalogo" class="btn btn-sm btn-primary">Guardar</button>
                <button wire:click="$set('sede_id_catalogo', null)" class="btn btn-sm btn-link">Cerrar</button>

                @if ($sedeCatalogo->slug)
                    @php $enlace = url('/catalogo/' . $sedeCatalogo->slug); @endphp
                    <div class="d-flex gap-2 flex-wrap mt-3">
                        <a href="{{ $enlace }}" target="_blank" class="btn btn-sm btn-outline-secondary">Ver
                            catálogo</a>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                            onclick="navigator.clipboard.writeText('{{ $enlace }}'); this.innerText = '¡Copiado!'">
                            Copiar enlace
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <p class="small text-muted mt-3">Al crear una sede nueva, no se activa ninguna talla automáticamente — actívalas en
        la pantalla de "Tallas" según lo que vendas ahí. Si en una tienda trabajan 2 o más vendedoras cobrando al mismo
        tiempo, crea una caja adicional para cada una. El catálogo solo muestra los productos marcados con el
        interruptor "Catálogo" en Inventario y que tengan stock.</p>

</div>
