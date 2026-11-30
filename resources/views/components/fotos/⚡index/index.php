<?php

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\OptimizadorImagen;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

new class extends Component
{
    use WithFileUploads;

    public $buscar = '';

    // producto al que se le están subiendo fotos ahora
    public $productoSubidaId = null;
    public $fotos = [];
    public $color = '';

    protected function maxFotos(): int
    {
        return 8;
    }

    public function abrirSubida($productId)
    {
        $this->resetErrorBag();
        $this->fotos = [];
        $this->color = '';
        $this->productoSubidaId = $this->productoSubidaId === $productId ? null : $productId;
    }

    public function subirFotos()
    {
        // Product::find respeta el filtro por tienda: solo productos de la sede activa
        $producto = Product::with('variants')->find($this->productoSubidaId);

        if (!$producto) {
            return;
        }

        $this->validate([
            'fotos' => 'required|array|min:1|max:6',
            'fotos.*' => 'image|mimes:jpg,jpeg,png,webp|max:12288',
        ], [
            'fotos.required' => 'Elige al menos una foto.',
            'fotos.max' => 'Puedes subir hasta 6 fotos a la vez.',
            'fotos.*.image' => 'Todos los archivos deben ser imágenes.',
            'fotos.*.mimes' => 'Solo se aceptan fotos JPG, PNG o WebP.',
            'fotos.*.max' => 'Cada foto puede pesar hasta 12 MB.',
        ]);

        $actuales = ProductImage::where('product_id', $producto->id)->count();
        $disponibles = $this->maxFotos() - $actuales;

        if (count($this->fotos) > $disponibles) {
            $this->addError('fotos', "Cada producto puede tener hasta {$this->maxFotos()} fotos (te quedan {$disponibles}).");
            return;
        }

        if ($this->color !== '' && !$producto->variants->contains('color', $this->color)) {
            $this->addError('color', 'Ese color no existe en este producto.');
            return;
        }

        // carpeta dentro de public/uploads, una por tienda y producto
        $carpetaRelativa = "uploads/catalogo/{$producto->business_location_id}/{$producto->id}";
        $carpetaFisica = public_path($carpetaRelativa);
        File::ensureDirectoryExists($carpetaFisica);

        $orden = (int) ProductImage::where('product_id', $producto->id)->max('orden');
        $subidas = 0;
        $fallidas = 0;

        foreach ($this->fotos as $foto) {
            try {
                $nombre = (string) Str::uuid();

                OptimizadorImagen::guardarVersiones(
                    $foto->getRealPath(),
                    "{$carpetaFisica}/{$nombre}.webp",
                    "{$carpetaFisica}/{$nombre}_m.webp"
                );

                $orden++;

                ProductImage::create([
                    'product_id' => $producto->id,
                    'color' => $this->color ?: null,
                    'ruta' => "{$carpetaRelativa}/{$nombre}.webp",
                    'orden' => $orden,
                ]);

                $subidas++;
            } catch (\Throwable $e) {
                report($e);
                $fallidas++;
            }
        }

        $this->fotos = [];
        $this->color = '';
        $this->productoSubidaId = null;

        if ($subidas > 0) {
            session()->flash('ok', "{$subidas} foto(s) subida(s) y optimizada(s) con éxito.");
        }

        if ($fallidas > 0) {
            session()->flash('error', "{$fallidas} foto(s) no se pudieron procesar. Prueba con otra imagen (JPG o PNG).");
        }
    }

    // la foto con el orden más bajo es la portada del catálogo
    public function hacerPortada($imageId)
    {
        $foto = ProductImage::find($imageId);

        if (!$foto || !Product::find($foto->product_id)) {
            return;
        }

        ProductImage::where('product_id', $foto->product_id)
            ->where('id', '!=', $foto->id)
            ->increment('orden');

        $foto->update(['orden' => 0]);
    }

    public function cambiarColor($imageId, $color)
    {
        $foto = ProductImage::find($imageId);

        if (!$foto) {
            return;
        }

        $producto = Product::with('variants')->find($foto->product_id);

        if (!$producto) {
            return;
        }

        $color = trim((string) $color);

        if ($color !== '' && !$producto->variants->contains('color', $color)) {
            return;
        }

        $foto->update(['color' => $color ?: null]);
    }

    public function eliminarFoto($imageId)
    {
        $foto = ProductImage::find($imageId);

        if (!$foto || !Product::find($foto->product_id)) {
            return;
        }

        File::delete([public_path($foto->ruta), public_path($foto->rutaMiniatura())]);
        $foto->delete();
    }

    public function render()
    {
        $busqueda = trim($this->buscar);

        return $this->view([
            'productos' => Product::with(['images', 'variants'])
                ->when($busqueda, fn($q) => $q->where('nombre', 'like', "%{$busqueda}%"))
                ->orderBy('nombre')
                ->get(),
            'maxFotos' => $this->maxFotos(),
        ]);
    }
};
