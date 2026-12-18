<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\MenuCatering;
use App\Models\PaketCatering;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuGuestController extends Controller
{
    public function index(Request $request)
    {
        $selectedCategory = $request->input('kategori', 'all');

        // Query Builder untuk Menu Catering (CRUD 2)
        $query = DB::table('menu_caterings')
            ->where('status', 'Tersedia');

        if ($selectedCategory && $selectedCategory !== 'all') {
            $query->where('kategori', $selectedCategory);
        }

        // Filter Search
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama_menu', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        $rawMenus = $query->orderBy('nama_menu', 'asc')->get();
        $menuImages = ProductImage::where('imageable_type', MenuCatering::class)
            ->whereIn('imageable_id', $rawMenus->pluck('id'))
            ->get()
            ->groupBy('imageable_id');

        $menus = $rawMenus->map(function ($menu) use ($menuImages) {
            $galleryUrls = ProductImage::resolveMenuGalleryUrls(
                $menu->foto,
                $menuImages->get($menu->id, collect())
            );
            $menu->gallery_urls = $galleryUrls;
            $menu->foto_url = $galleryUrls[0];
            $menu->formatted_harga = 'Rp ' . number_format($menu->harga, 0, ',', '.');
            return $menu;
        });

        // Opsi Kategori untuk Filter Button
        $categories = [
            'Semua Menu'      => 'all',
            'Paket Prasmanan' => 'Paket Prasmanan',
            'Main Course'     => 'Main Course',
            'Starter'         => 'Starter',
            'Dessert'         => 'Dessert',
            'Beverage'        => 'Beverage',
            'Snack Box'       => 'Snack Box',
        ];

        // Ambil data Paket Catering beserta galeri gambarnya (Eloquent ORM - CRUD 1)
        $pakets = PaketCatering::with('images')->where('status', 'Tersedia')->get();

        return view('guest.menu', compact('menus', 'categories', 'selectedCategory', 'pakets'));
    }
}