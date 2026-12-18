<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    use HasFactory;

    protected $table = 'product_images';

    protected $fillable = [
        'imageable_type',
        'imageable_id',
        'file_path',
        'original_name',
    ];

    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * URL publik gambar galeri produk.
     */
    public function getUrlAttribute(): string
    {
        if (filter_var($this->file_path, FILTER_VALIDATE_URL)) {
            return $this->file_path;
        }

        if (Storage::disk('public')->exists($this->file_path)) {
            return asset('storage/' . $this->file_path);
        }

        return asset($this->file_path);
    }

    /**
     * Simpan beberapa file upload sekaligus untuk sebuah produk.
     *
     * @param  array<\Illuminate\Http\UploadedFile>  $files
     */
    public static function storeMultiple(string $type, int $id, array $files, string $directory): void
    {
        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }

            $path = $file->store($directory, 'public');

            self::create([
                'imageable_type' => $type,
                'imageable_id'   => $id,
                'file_path'      => $path,
                'original_name'  => $file->getClientOriginalName(),
            ]);
        }
    }

    /**
     * Hapus gambar galeri terpilih milik sebuah produk.
     *
     * @param  array<int|string>  $imageIds
     */
    public static function deleteSelected(string $type, int $id, array $imageIds): void
    {
        if (empty($imageIds)) {
            return;
        }

        $images = self::where('imageable_type', $type)
            ->where('imageable_id', $id)
            ->whereIn('id', $imageIds)
            ->get();

        foreach ($images as $image) {
            if (Storage::disk('public')->exists($image->file_path)) {
                Storage::disk('public')->delete($image->file_path);
            }
            $image->delete();
        }
    }

    /**
     * Hapus seluruh gambar galeri milik sebuah produk.
     */
    public static function deleteFor(string $type, int $id): void
    {
        $images = self::where('imageable_type', $type)
            ->where('imageable_id', $id)
            ->get();

        foreach ($images as $image) {
            if (Storage::disk('public')->exists($image->file_path)) {
                Storage::disk('public')->delete($image->file_path);
            }
            $image->delete();
        }
    }

    /**
     * Susun daftar URL gambar untuk item Menu Catering (termasuk fallback foto utama).
     *
     * @param  iterable<\App\Models\ProductImage>  $galleryImages
     * @return array<int, string>
     */
    public static function resolveMenuGalleryUrls(?string $legacyFoto, iterable $galleryImages): array
    {
        $urls = [];

        if ($legacyFoto) {
            if (filter_var($legacyFoto, FILTER_VALIDATE_URL)) {
                $urls[] = $legacyFoto;
            } elseif (file_exists(public_path('uploads/menu/' . $legacyFoto))) {
                $urls[] = asset('uploads/menu/' . $legacyFoto);
            } elseif (file_exists(public_path('assets-guest/img/' . $legacyFoto))) {
                $urls[] = asset('assets-guest/img/' . $legacyFoto);
            } elseif (file_exists(public_path('assets-guest/images/' . $legacyFoto))) {
                $urls[] = asset('assets-guest/images/' . $legacyFoto);
            } elseif (Storage::disk('public')->exists($legacyFoto)) {
                $urls[] = asset('storage/' . $legacyFoto);
            }
        }

        foreach ($galleryImages as $img) {
            $urls[] = $img->url;
        }

        $urls = array_values(array_unique(array_filter($urls)));

        if (empty($urls)) {
            $urls[] = asset('assets-guest/img/hero.png');
        }

        return $urls;
    }
}
