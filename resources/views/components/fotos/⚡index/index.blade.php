<div class="container py-4">

    @if (session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <h2 class="h4 fw-bold mb-1">Fotos de productos</h2>
    <p class="text-muted small mb-3">
        Las fotos se optimizan solas al subirlas (se reducen y se convierten a un formato liviano).
        La <strong>primera</strong> foto de cada producto es la portada que verá el cliente en el catálogo.
    </p>

    <div class="mb-3">
        <input type="text" wire:model.live.debounce.300ms="buscar" class="form-control"
            placeholder="🔍 Buscar producto por nombre...">
    </div>

    @forelse ($productos as $producto)
        @php
            $colores = $producto->variants->pluck('color')->filter()->unique()->values();
            $lleno = $producto->images->count() >= $maxFotos;
        @endphp

        <div class="card mb-3" wire:key="foto-prod-{{ $producto->id }}">
            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div>
                        <strong>{{ $producto->nombre }}</strong>
                        <span class="badge {{ $producto->mostrar_en_catalogo ? 'bg-success' : 'bg-secondary' }} ms-1">
                            {{ $producto->mostrar_en_catalogo ? 'En catálogo' : 'Oculto' }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="small text-muted">{{ $producto->images->count() }}/{{ $maxFotos }} fotos</span>
                        <button class="btn btn-sm btn-primary" wire:click="abrirSubida({{ $producto->id }})"
                            {{ $lleno ? 'disabled' : '' }}>
                            + Agregar fotos
                        </button>
                    </div>
                </div>

                @if ($productoSubidaId === $producto->id)
                    <div class="border rounded p-2 mb-3 bg-light">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-6">
                                <label class="form-label small mb-1">Fotos (hasta 6 a la vez)</label>
                                <input type="file" wire:model="fotos" multiple accept="image/*"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small mb-1">Color de estas fotos</label>
                                <select wire:model="color" class="form-select form-select-sm">
                                    <option value="">General (todos los colores)</option>
                                    @foreach ($colores as $c)
                                        <option value="{{ $c }}">{{ $c }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-3">
                                <button wire:click="subirFotos" wire:loading.attr="disabled"
                                    wire:target="subirFotos,fotos" class="btn btn-sm btn-success w-100">
                                    <span wire:loading.remove wire:target="subirFotos">
                                        Subir {{ count($fotos) ? '(' . count($fotos) . ')' : '' }}
                                    </span>
                                    <span wire:loading wire:target="subirFotos">Optimizando fotos...</span>
                                </button>
                            </div>
                        </div>

                        <div wire:loading wire:target="fotos" class="small text-muted mt-1">Cargando fotos...</div>

                        @error('fotos')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('fotos.*')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('color')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                @if ($producto->images->isEmpty())
                    <p class="text-muted small mb-0">Aún no tiene fotos.</p>
                @else
                    <div class="row row-cols-3 row-cols-md-5 g-2">
                        @foreach ($producto->images as $i => $foto)
                            <div class="col" wire:key="foto-{{ $foto->id }}">
                                <div class="border rounded overflow-hidden bg-white">
                                    <div class="position-relative">
                                        <img src="{{ $foto->url_miniatura }}" alt="{{ $producto->nombre }}"
                                            loading="lazy" style="width:100%; aspect-ratio:1/1; object-fit:cover;">
                                        @if ($i === 0)
                                            <span
                                                class="badge bg-primary position-absolute top-0 start-0 m-1">Portada</span>
                                        @endif
                                    </div>

                                    <div class="p-1">
                                        <select wire:change="cambiarColor({{ $foto->id }}, $event.target.value)"
                                            wire:key="foto-color-{{ $foto->id }}-{{ $foto->color }}"
                                            class="form-select form-select-sm mb-1">
                                            <option value="">General</option>
                                            @if ($foto->color && !$colores->contains($foto->color))
                                                <option value="{{ $foto->color }}" selected>{{ $foto->color }}
                                                </option>
                                            @endif
                                            @foreach ($colores as $c)
                                                <option value="{{ $c }}"
                                                    {{ $foto->color === $c ? 'selected' : '' }}>
                                                    {{ $c }}
                                                </option>
                                            @endforeach
                                        </select>

                                        <div class="d-flex gap-1">
                                            @if ($i !== 0)
                                                <button class="btn btn-sm btn-outline-primary flex-fill"
                                                    wire:click="hacerPortada({{ $foto->id }})"
                                                    title="Usar como portada">★</button>
                                            @endif
                                            <button class="btn btn-sm btn-outline-danger flex-fill"
                                                wire:click="eliminarFoto({{ $foto->id }})"
                                                wire:confirm="¿Eliminar esta foto?" title="Eliminar">×</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

            </div>
        </div>
    @empty
        <p class="text-center text-muted py-4">No se encontraron productos.</p>
    @endforelse

</div>
