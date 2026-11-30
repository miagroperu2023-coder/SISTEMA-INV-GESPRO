<div>

    {{-- Cabecera fija: tienda, buscador y categorías --}}
    <div class="bg-white shadow-sm position-sticky top-0" style="z-index: 30;">
        <div class="container py-2" style="max-width: 720px;">

            <div class="mb-2">
                <div class="fw-bold">{{ $sede->nombre }}</div>
                @if ($sede->direccion)
                    <div class="small text-muted">{{ $sede->direccion }}</div>
                @endif
            </div>

            <div class="position-relative">
                <div class="input-group">
                    <span class="input-group-text bg-white">🔍</span>
                    <input type="text" wire:model.live.debounce.300ms="buscar"
                        wire:keydown.enter="cerrarSugerencias"
                        class="form-control border-start-0" autocomplete="off"
                        placeholder="Busca jeans, blusas, colores, tallas...">
                    @if ($buscar !== '')
                        <button type="button" class="btn btn-outline-secondary" wire:click="limpiar">×</button>
                    @endif
                </div>

                @if ($sugerencias->isNotEmpty())
                    <div class="list-group position-absolute w-100 shadow" style="z-index: 40;">
                        @foreach ($sugerencias as $s)
                            <button type="button" wire:key="sug-{{ $s->id }}"
                                wire:click="elegirSugerencia({{ $s->id }})"
                                class="list-group-item list-group-item-action">
                                {{ $s->nombre }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="d-flex gap-2 overflow-auto no-scrollbar pt-2 pb-1">
                <button type="button" wire:click="limpiar"
                    class="btn btn-sm rounded-pill text-nowrap {{ $esInicio ? 'btn-dark' : 'btn-outline-secondary' }}">
                    Todo
                </button>
                @foreach ($categorias as $cat)
                    <button type="button" wire:key="cat-{{ $cat->id }}"
                        wire:click="seleccionarCategoria({{ $cat->id }})"
                        class="btn btn-sm rounded-pill text-nowrap {{ (int) $categoriaId === (int) $cat->id ? 'btn-dark' : 'btn-outline-secondary' }}">
                        {{ $cat->nombre }}
                    </button>
                @endforeach
            </div>

        </div>
    </div>

    {{-- Productos --}}
    <div class="container py-3" style="max-width: 720px;">

        <h2 class="h6 fw-bold mb-2">
            {{ $esInicio ? 'Te puede interesar' : $total . ($total === 1 ? ' resultado' : ' resultados') }}
        </h2>

        @if ($productos->isEmpty())
            <div class="text-center text-muted py-5">
                <p class="mb-2">
                    {{ $esInicio ? 'Pronto tendremos productos disponibles.' : 'No encontramos productos con esa búsqueda.' }}
                </p>
                @if (!$esInicio)
                    <button type="button" wire:click="limpiar" class="btn btn-sm btn-outline-secondary">Ver todo</button>
                @endif
            </div>
        @else
            <div class="row row-cols-2 row-cols-md-3 g-2">
                @foreach ($productos as $producto)
                    @php
                        $precios = $producto->variants->pluck('precio_venta')->map(fn($p) => (float) $p);
                        $min = $precios->min();
                        $max = $precios->max();
                        $tallas = $producto->variants->pluck('size')->unique('id')->sortBy('orden')->values();
                        $ncolores = $producto->variants->pluck('color')->filter()->unique()->count();
                        $foto = $producto->images->first();
                    @endphp

                    <div class="col" wire:key="prod-{{ $producto->id }}">
                        <div class="prod-card h-100" wire:click="abrirDetalle({{ $producto->id }})">

                            @if ($foto)
                                <img src="{{ $foto->url_miniatura }}" alt="{{ $producto->nombre }}"
                                    class="prod-img" loading="lazy">
                            @else
                                <div class="prod-img d-flex align-items-center justify-content-center text-muted small">
                                    Sin foto
                                </div>
                            @endif

                            <div class="p-2">
                                <div class="small fw-semibold clamp-2" style="min-height: 2.6em;">
                                    {{ $producto->nombre }}
                                </div>
                                <div class="fw-bold">
                                    {{ $min != $max ? 'Desde ' : '' }}S/ {{ number_format($min, 2) }}
                                </div>
                                @if ($ncolores > 1)
                                    <div class="small text-muted">{{ $ncolores }} colores</div>
                                @endif
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    @foreach ($tallas->take(5) as $talla)
                                        <span class="badge bg-light text-dark border">{{ $talla->valor }}</span>
                                    @endforeach
                                    @if ($tallas->count() > 5)
                                        <span class="badge bg-light text-muted border">+{{ $tallas->count() - 5 }}</span>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Scroll infinito: al llegar aquí se cargan 5 productos más --}}
            @if ($hayMas)
                <div wire:key="mas-{{ $cantidad }}" wire:intersect="cargarMas"
                    class="text-center py-4 text-muted small">
                    <span class="spinner-border spinner-border-sm"></span> Cargando más productos...
                    <div>
                        <button type="button" wire:click="cargarMas" class="btn btn-sm btn-link">Ver más</button>
                    </div>
                </div>
            @endif
        @endif

    </div>

    {{-- Botón flotante de WhatsApp --}}
    @if ($whatsapp && !$detalle)
        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Hola, vengo del catálogo de ' . $sede->nombre . '. Tengo una consulta.') }}"
            target="_blank" rel="noopener"
            class="btn btn-success rounded-pill shadow position-fixed"
            style="right: 16px; bottom: 16px; z-index: 1040;">
            💬 Escríbenos
        </a>
    @endif

    {{-- Detalle del producto --}}
    @if ($detalle)
        @php
            $fotosDetalle = $detalle->images->map(fn($f) => $f->url)->values()->all();
            $minisDetalle = $detalle->images->map(fn($f) => $f->url_miniatura)->values()->all();
            $preciosD = $detalle->variants->pluck('precio_venta')->map(fn($p) => (float) $p);
            $porColor = $detalle->variants->groupBy(fn($v) => $v->color ?: 'Único');
            $mensaje = 'Hola, vengo del catálogo de ' . $sede->nombre . '. Me interesa: ' . $detalle->nombre;
        @endphp

        <div class="position-fixed top-0 start-0 w-100 h-100"
            style="background: rgba(0,0,0,.55); z-index: 1050; overflow-y: auto;"
            wire:click.self="cerrarDetalle">

            <div class="mx-auto bg-white" style="max-width: 520px; min-height: 100vh;"
                x-data="{ i: 0, fotos: @js($fotosDetalle), minis: @js($minisDetalle) }">

                <div class="position-relative" style="background: #f1f4f9;">
                    <button type="button" class="btn btn-light rounded-circle shadow position-absolute"
                        style="top: 10px; right: 10px; z-index: 2;" wire:click="cerrarDetalle">✕</button>

                    <template x-if="fotos.length > 0">
                        <img :src="fotos[i]" alt="{{ $detalle->nombre }}"
                            style="width: 100%; aspect-ratio: 4 / 5; object-fit: contain; display: block;">
                    </template>

                    @if (empty($fotosDetalle))
                        <div class="d-flex align-items-center justify-content-center text-muted"
                            style="aspect-ratio: 4 / 5;">Sin foto</div>
                    @endif
                </div>

                <div class="d-flex gap-2 p-2 overflow-auto no-scrollbar" x-show="fotos.length > 1">
                    <template x-for="(mini, n) in minis" :key="n">
                        <img :src="mini" @click="i = n" alt=""
                            class="rounded border"
                            :class="i === n ? 'border-dark border-2' : ''"
                            style="width: 56px; height: 56px; object-fit: cover; cursor: pointer; flex: none;">
                    </template>
                </div>

                <div class="p-3">
                    <h3 class="h5 fw-bold mb-1">{{ $detalle->nombre }}</h3>
                    <div class="h4 fw-bold mb-3">
                        {{ $preciosD->min() != $preciosD->max() ? 'Desde ' : '' }}S/ {{ number_format($preciosD->min(), 2) }}
                    </div>

                    @if ($detalle->descripcion)
                        <p class="text-muted small">{{ $detalle->descripcion }}</p>
                    @endif

                    <div class="small fw-semibold text-uppercase text-muted mb-2">Disponible en</div>
                    @foreach ($porColor as $color => $variantes)
                        <div class="mb-2" wire:key="det-color-{{ $loop->index }}">
                            <div class="small fw-semibold">{{ $color }}</div>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach ($variantes->sortBy(fn($v) => $v->size->orden) as $v)
                                    <span class="badge bg-light text-dark border">{{ $v->size->valor }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode($mensaje) }}"
                            target="_blank" rel="noopener" class="btn btn-success btn-lg w-100 mt-3">
                            Consultar por WhatsApp
                        </a>
                    @endif
                </div>

            </div>
        </div>
    @endif

</div>