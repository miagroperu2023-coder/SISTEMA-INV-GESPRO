<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BusinessLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'nombre',
        'direccion',
        'telefono',
        'slug',
        'whatsapp',
        'catalogo_activo',
    ];

    protected $casts = [
        'catalogo_activo' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function cashiers()
    {
        return $this->hasMany(Cashier::class);
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function sizeSets()
    {
        return $this->belongsToMany(SizeSet::class, 'business_location_size_set')
            ->withPivot('estado')
            ->withTimestamps();
    }

    // helper: solo las tallas activas de esta sede, agrupadas por tipo
    public function tallasActivas()
    {
        return $this->sizeSets()
            ->wherePivot('estado', 'ACTIVO')
            ->orderBy('tipo')
            ->orderBy('orden')
            ->get()
            ->groupBy('tipo');
    }

    public function vendedores()
    {
        return $this->belongsToMany(User::class, 'business_location_user')->withTimestamps();
    }

    // enlace único: "Tienda Norte" -> tienda-norte (o tienda-norte-2 si ya existe)
    public static function generarSlug(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'tienda';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    // número de la sede o, si no tiene, el del negocio; listo para wa.me
    public function numeroWhatsapp(): ?string
    {
        $numero = $this->whatsapp ?: $this->business?->whatsapp;

        if (!$numero) {
            return null;
        }

        $numero = preg_replace('/\D/', '', $numero);

        return strlen($numero) === 9 ? '51' . $numero : $numero;
    }
}
