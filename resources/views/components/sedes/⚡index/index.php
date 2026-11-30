<?php

use Livewire\Component;
use App\Models\Cashier;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

new class extends Component
{
    // form de nueva sede
    public $mostrarForm = false;
    public $nombre;
    public $direccion;
    public $telefono;

    // form de nueva caja dentro de una sede existente
    public $mostrarFormCaja = false;
    public $nombre_caja;
    public $sede_id_para_caja;

    // configuración del catálogo web de una sede
    public $sede_id_catalogo = null;
    public $cat_slug;
    public $cat_whatsapp;

    protected function negocioDelDueno()
    {
        return auth()->user()->businesses()->wherePivot('rol', 'dueño')->first();
    }

    // devuelve la sede solo si pertenece al negocio de este dueño
    protected function sedeDelDueno($sedeId)
    {
        return $this->negocioDelDueno()?->locations()->where('id', $sedeId)->first();
    }

    public function abrirForm()
    {
        $this->reset(['nombre', 'direccion', 'telefono']);
        $this->mostrarForm = true;
    }

    public function guardar()
    {
        $this->validate(['nombre' => 'required|string|max:255']);

        $business = $this->negocioDelDueno();

        if (!$business) {
            session()->flash('error', 'No tienes permisos para crear sedes en este negocio.');
            return;
        }

        $sede = $business->agregarSede($this->nombre, $this->direccion, $this->telefono);

        $this->mostrarForm = false;
        session()->flash('ok', "Sede '{$sede->nombre}' creada con éxito.");
    }

    public function abrirFormCaja($sedeId)
    {
        $this->sede_id_para_caja = $sedeId;
        $this->nombre_caja = '';
        $this->mostrarFormCaja = true;
    }

    public function crearCaja()
    {
        $this->validate(['nombre_caja' => 'required|string|max:255']);

        $sede = $this->sedeDelDueno($this->sede_id_para_caja);

        if (!$sede) {
            session()->flash('error', 'Esa tienda no pertenece a tu negocio.');
            return;
        }

        Cashier::create([
            'business_location_id' => $sede->id,
            'nombre' => $this->nombre_caja,
        ]);

        $this->mostrarFormCaja = false;
        session()->flash('ok', 'Caja creada con éxito.');
    }

    // ---------- Catálogo web ----------

    public function abrirCatalogo($sedeId)
    {
        $sede = $this->sedeDelDueno($sedeId);

        if (!$sede) {
            return;
        }

        $this->resetErrorBag();
        $this->sede_id_catalogo = $sede->id;
        $this->cat_slug = $sede->slug;
        $this->cat_whatsapp = $sede->whatsapp;
    }

    public function guardarCatalogo()
    {
        $sede = $this->sedeDelDueno($this->sede_id_catalogo);

        if (!$sede) {
            return;
        }

        // "Tienda Norte" -> tienda-norte ; el WhatsApp queda solo con números
        $this->cat_slug = Str::slug((string) $this->cat_slug);
        $this->cat_whatsapp = preg_replace('/\D/', '', (string) $this->cat_whatsapp);

        $this->validate([
            'cat_slug' => [
                'required',
                'max:100',
                Rule::unique('business_locations', 'slug')->ignore($sede->id),
            ],
            'cat_whatsapp' => 'nullable|digits_between:9,15',
        ], [
            'cat_slug.required' => 'Escribe el nombre del enlace (ej. tienda-norte).',
            'cat_slug.unique' => 'Ese enlace ya está en uso, prueba con otro.',
            'cat_whatsapp.digits_between' => 'El WhatsApp debe tener entre 9 y 15 dígitos (solo números).',
        ]);

        $sede->update([
            'slug' => $this->cat_slug,
            'whatsapp' => $this->cat_whatsapp ?: null,
        ]);

        $this->sede_id_catalogo = null;
        session()->flash('ok', 'Catálogo de la tienda actualizado.');
    }

    public function toggleCatalogo($sedeId)
    {
        $negocio = $this->negocioDelDueno();
        $sede = $this->sedeDelDueno($sedeId);

        if (!$negocio || !$sede) {
            return;
        }

        if (!$negocio->catalogo_habilitado) {
            session()->flash('error', 'El catálogo web aún no está habilitado para tu negocio.');
            return;
        }

        if (!$sede->catalogo_activo && empty($sede->slug)) {
            session()->flash('error', 'Primero configura el enlace de esta tienda.');
            return;
        }

        $sede->update(['catalogo_activo' => !$sede->catalogo_activo]);
    }

    public function render()
    {
        $business = $this->negocioDelDueno();
        $sedes = $business?->locations()->with('cashiers')->get() ?? collect();

        return $this->view([
            'sedes' => $sedes,
            'catalogoHabilitado' => (bool) $business?->catalogo_habilitado,
            'sedeCatalogo' => $this->sede_id_catalogo
                ? $sedes->firstWhere('id', $this->sede_id_catalogo)
                : null,
        ]);
    }
};
