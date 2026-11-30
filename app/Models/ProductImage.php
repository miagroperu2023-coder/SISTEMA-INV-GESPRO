<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'color',
        'ruta',
        'orden',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // la miniatura vive en la misma carpeta, con el mismo nombre + "_m"
    public function rutaMiniatura(): string
    {
        return preg_replace('/\.webp$/', '_m.webp', $this->ruta);
    }

    // $foto->url           -> foto principal
    // $foto->url_miniatura -> miniatura
    public function getUrlAttribute(): string
    {
        return asset($this->ruta);
    }

    public function getUrlMiniaturaAttribute(): string
    {
        return asset($this->rutaMiniatura());
    }
}
