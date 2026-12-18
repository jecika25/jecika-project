<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PaketCatering extends Model
{
    use HasFactory;

    protected $table = 'paket_caterings';

    protected $fillable = [
        'nama_paket',
        'jenis_paket',
        'harga_paket',
        'minimal_porsi',
        'deskripsi',
        'fasilitas',
        'status',
        'foto',
    ];

    public function images(): MorphMany
    {
        return $this->morphMany(ProductImage::class, 'imageable');
    }
    
    public function menus()
    {
        return $this->hasMany(MenuCatering::class, 'kategori', 'nama_paket');
    }

    /**
     * Daftar URL semua gambar paket (foto utama + multiple upload).
     */
    public function getGalleryUrlsAttribute(): array
    {
        $urls = [];

        if ($this->foto) {
            if (filter_var($this->foto, FILTER_VALIDATE_URL)) {
                $urls[] = $this->foto;
            } elseif (file_exists(public_path('uploads/paket/' . $this->foto))) {
                $urls[] = asset('uploads/paket/' . $this->foto);
            } elseif (file_exists(public_path('assets-guest/img/' . $this->foto))) {
                $urls[] = asset('assets-guest/img/' . $this->foto);
            } elseif (file_exists(public_path('assets-guest/images/' . $this->foto))) {
                $urls[] = asset('assets-guest/images/' . $this->foto);
            } elseif (file_exists(public_path($this->foto))) {
                $urls[] = asset($this->foto);
            }
        }

        foreach ($this->images as $img) {
            $urls[] = $img->url;
        }

        $urls = array_values(array_unique(array_filter($urls)));

        if (empty($urls)) {
            $urls[] = asset('assets-guest/img/hero.png');
        }

        return $urls;
    }

    /**
     * Format harga paket ke format Rupiah
     */
    public function getFormattedHargaAttribute(): string
    {
        return 'Rp ' . number_format($this->harga_paket, 0, ',', '.');
    }

    /**
     * Fallback URL Foto Paket
     */
    public function getFotoUrlAttribute(): string
    {
        return $this->gallery_urls[0];
    }
}
