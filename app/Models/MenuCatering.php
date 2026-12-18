<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MenuCatering extends Model
{
    use HasFactory;

    protected $table = 'menu_caterings';

    protected $fillable = [
        'nama_menu',
        'kategori',
        'harga',
        'deskripsi',
        'foto',
        'status',
        'minimal_porsi',
    ];

    public function images(): MorphMany
    {
        return $this->morphMany(ProductImage::class, 'imageable');
    }

    /**
     * Daftar URL gambar galeri menu (foto utama + multiple upload).
     */
    public function getGalleryUrlsAttribute(): array
    {
        return ProductImage::resolveMenuGalleryUrls($this->foto, $this->images);
    }

    /**
     * Format harga ke Rupiah
     */
    public function getFormattedHargaAttribute(): string
    {
        return 'Rp ' . number_format($this->harga, 0, ',', '.');
    }

    /**
     * Get Foto URL with sensible fallbacks
     */
    public function getFotoUrlAttribute(): string
    {
        return $this->gallery_urls[0];
    }
}
