<?php

namespace App\Http\Controllers;

use App\Models\MenuCatering;
use App\Models\PaketCatering;
use App\Models\Pesanan;
use App\Models\ProductImage;
use App\Notifications\PesananMasukNotification;
use App\Notifications\StatusPesananNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MenuCateringController extends Controller
{
    protected $kategoriOptions = [
        'Paket Prasmanan',
        'Main Course',
        'Starter',
        'Dessert',
        'Beverage',
        'Snack Box'
    ];

    public function index(Request $request)
{
    $query = DB::table('menu_caterings');

    if ($request->filled('q')) {
        $search = $request->q;
        $query->where(function ($q) use ($search) {
            $q->where('nama_menu', 'like', "%{$search}%")
              ->orWhere('deskripsi', 'like', "%{$search}%");
        });
    }

    if ($request->filled('kategori') && $request->kategori !== 'all') {
        $query->where('kategori', $request->kategori);
    }

    if ($request->filled('status') && $request->status !== 'all') {
        $query->where('status', $request->status);
    }

    // Ambil data dengan pagination
    $menus = $query->orderBy('id', 'desc')->paginate(8)->withQueryString();
    $menuImages = ProductImage::where('imageable_type', MenuCatering::class)
        ->whereIn('imageable_id', $menus->pluck('id'))
        ->get()
        ->groupBy('imageable_id');

    // Mapping foto_url, gallery_urls, dan formatted_harga untuk View Admin
    $menus->through(function ($menu) use ($menuImages) {
        $gallery = ProductImage::resolveMenuGalleryUrls(
            $menu->foto,
            $menuImages->get($menu->id, collect())
        );
        $menu->gallery_urls = $gallery;
        $menu->gallery_count = count($gallery);
        $menu->foto_url = $gallery[0];

        // Format harga rupiah
        $menu->formatted_harga = 'Rp ' . number_format($menu->harga, 0, ',', '.');

        return $menu;
    });

    $stats = [
        'total'          => DB::table('menu_caterings')->count(),
        'tersedia'       => DB::table('menu_caterings')->where('status', 'Tersedia')->count(),
        'habis'          => DB::table('menu_caterings')->where('status', 'Habis')->count(),
        'kategori_count' => DB::table('menu_caterings')->distinct('kategori')->count('kategori'),
        'main_course'    => DB::table('menu_caterings')->where('kategori', 'Main Course')->count(),
        'paket'          => DB::table('menu_caterings')->where('kategori', 'Paket Prasmanan')->count(),
    ];

    $categories = $this->kategoriOptions;
    $kategoriOptions = $this->kategoriOptions;

    return view('admin.menu.index', compact('menus', 'stats', 'categories', 'kategoriOptions'));
}

    public function create()
    {
        $categories = $this->kategoriOptions;
        return view('admin.menu.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_menu'     => 'required|string|max:255',
            'kategori'      => 'required|string',
            'harga'         => 'required|numeric|min:0',
            'minimal_porsi' => 'required|integer|min:1',
            'deskripsi'     => 'nullable|string',
            'status'        => 'required|in:Tersedia,Habis',
            'foto'          => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'fotos'         => 'nullable|array',
            'fotos.*'       => 'image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'fotos.*.image' => 'Setiap file yang diunggah harus berupa gambar.',
            'fotos.*.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'fotos.*.max'   => 'Ukuran masing-masing gambar maksimal 2 MB.',
        ]);

        $fotoName = null;
        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $fotoName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/menu'), $fotoName);
        }

        $menuId = DB::table('menu_caterings')->insertGetId([
            'nama_menu'     => $request->nama_menu,
            'kategori'      => $request->kategori,
            'harga'         => $request->harga,
            'minimal_porsi' => $request->minimal_porsi,
            'deskripsi'     => $request->deskripsi,
            'status'        => $request->status,
            'foto'          => $fotoName,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        if ($request->hasFile('fotos')) {
            ProductImage::storeMultiple(
                MenuCatering::class,
                (int) $menuId,
                $request->file('fotos'),
                'products/menu'
            );
        }

        return redirect()->route('admin.menu.index')->with('success', 'Menu catering berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $menu = DB::table('menu_caterings')->where('id', $id)->first();

        if (!$menu) {
            return redirect()->route('admin.menu.index')->with('error', 'Menu tidak ditemukan!');
        }

        $galleryImages = ProductImage::where('imageable_type', MenuCatering::class)
            ->where('imageable_id', $menu->id)
            ->get();
        $menu->gallery_urls = ProductImage::resolveMenuGalleryUrls($menu->foto, $galleryImages);
        $menu->foto_url = $menu->gallery_urls[0];
        $categories = $this->kategoriOptions;

        return view('admin.menu.edit', compact('menu', 'categories', 'galleryImages'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_menu'       => 'required|string|max:255',
            'kategori'        => 'required|string',
            'harga'           => 'required|numeric|min:0',
            'minimal_porsi'   => 'required|integer|min:1',
            'status'          => 'required|in:Tersedia,Habis',
            'foto'            => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'fotos'           => 'nullable|array',
            'fotos.*'         => 'image|mimes:jpeg,png,jpg,webp|max:2048',
            'delete_images'   => 'nullable|array',
            'delete_images.*' => 'integer',
        ], [
            'fotos.*.image' => 'Setiap file yang diunggah harus berupa gambar.',
            'fotos.*.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'fotos.*.max'   => 'Ukuran masing-masing gambar maksimal 2 MB.',
        ]);

        $menu = DB::table('menu_caterings')->where('id', $id)->first();

        if (!$menu) {
            return redirect()->route('admin.menu.index')->with('error', 'Menu tidak ditemukan!');
        }

        $fotoName = $menu->foto;
        if ($request->hasFile('foto')) {
            if ($menu->foto && File::exists(public_path('uploads/menu/' . $menu->foto))) {
                File::delete(public_path('uploads/menu/' . $menu->foto));
            }

            $file = $request->file('foto');
            $fotoName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/menu'), $fotoName);
        }

        DB::table('menu_caterings')->where('id', $id)->update([
            'nama_menu'     => $request->nama_menu,
            'kategori'      => $request->kategori,
            'harga'         => $request->harga,
            'minimal_porsi' => $request->minimal_porsi,
            'deskripsi'     => $request->deskripsi,
            'status'        => $request->status,
            'foto'          => $fotoName,
            'updated_at'    => now(),
        ]);

        if ($request->filled('delete_images')) {
            ProductImage::deleteSelected(MenuCatering::class, (int) $id, $request->input('delete_images', []));
        }

        if ($request->hasFile('fotos')) {
            ProductImage::storeMultiple(
                MenuCatering::class,
                (int) $id,
                $request->file('fotos'),
                'products/menu'
            );
        }

        return redirect()->route('admin.menu.index')->with('success', 'Menu catering berhasil diperbarui!');
    }

    public function guestIndex()
    {
        $query = DB::table('menu_caterings');

        if (request()->filled('q')) {
            $search = request()->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama_menu', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if (request()->filled('kategori') && request()->kategori !== 'all') {
            $query->where('kategori', request()->kategori);
        }

        $menus = $query->orderBy('kategori')->orderBy('nama_menu')->get();
        $menuImages = ProductImage::where('imageable_type', MenuCatering::class)
            ->whereIn('imageable_id', $menus->pluck('id'))
            ->get()
            ->groupBy('imageable_id');

        $menus->transform(function ($menu) use ($menuImages) {
            $gallery = ProductImage::resolveMenuGalleryUrls(
                $menu->foto,
                $menuImages->get($menu->id, collect())
            );
            $menu->gallery_urls = $gallery;
            $menu->foto_url = $gallery[0];
            $menu->formatted_harga = 'Rp ' . number_format($menu->harga, 0, ',', '.');
            return $menu;
        });

        $categories = [
            'Semua' => 'all',
            'Paket Prasmanan' => 'Paket Prasmanan',
            'Main Course' => 'Main Course',
            'Starter' => 'Starter',
            'Dessert' => 'Dessert',
            'Beverage' => 'Beverage',
            'Snack Box' => 'Snack Box',
        ];

        $selectedCategory = request()->get('kategori', 'all');
        $search = request()->get('q', '');
        $pakets = PaketCatering::with('images')->get();

        return view('guest.menu', compact('menus', 'categories', 'selectedCategory', 'search', 'pakets'));
    }

    public function destroy($id)
    {
        $menu = DB::table('menu_caterings')->where('id', $id)->first();

        if ($menu) {
            if ($menu->foto && File::exists(public_path('uploads/menu/' . $menu->foto))) {
                File::delete(public_path('uploads/menu/' . $menu->foto));
            }

            ProductImage::deleteFor(MenuCatering::class, (int) $id);
            DB::table('menu_caterings')->where('id', $id)->delete();
        }

        return redirect()->route('admin.menu.index')->with('success', 'Menu catering berhasil dihapus!');
    }

    /**
     * Memproses pemesanan catering dari halaman tamu (checkout) dan mengirim email konfirmasi.
     */
    public function submitOrder(Request $request)
    {
        $validated = $request->validate([
            'menu_id'       => 'nullable|integer',
            'nama_menu'     => 'required|string|max:255',
            'harga_satuan'  => 'nullable|numeric|min:0',
            'nama_pemesan'  => 'required|string|max:150',
            'no_hp'         => 'required|string|max:30',
            'email'         => 'nullable|email|max:150',
            'jumlah_porsi'  => 'required|integer|min:1',
            'tanggal_acara' => 'nullable|date',
            'jenis_acara'   => 'nullable|string|max:100',
            'alamat'        => 'nullable|string',
            'catatan'       => 'nullable|string',
        ]);

        $menu = !empty($validated['menu_id'])
            ? DB::table('menu_caterings')->where('id', $validated['menu_id'])->first()
            : null;

        $hargaSatuan = $menu ? (float) $menu->harga : (float) ($validated['harga_satuan'] ?? 0);
        $totalHarga = $hargaSatuan * (int) $validated['jumlah_porsi'];
        $emailPemesan = ($validated['email'] ?? null) ?: Auth::user()?->email;

        $pesanan = Pesanan::create([
            'kode_pesanan'  => 'NC-' . strtoupper(Str::random(6)),
            'menu_id'       => $menu?->id ?? ($validated['menu_id'] ?? null),
            'nama_menu'     => $menu?->nama_menu ?? $validated['nama_menu'],
            'nama_pemesan'  => $validated['nama_pemesan'],
            'email'         => $emailPemesan,
            'no_hp'         => $validated['no_hp'],
            'alamat'        => $validated['alamat'] ?? null,
            'jumlah_porsi'  => $validated['jumlah_porsi'],
            'total_harga'   => $totalHarga,
            'tanggal_acara' => $validated['tanggal_acara'] ?? null,
            'jenis_acara'   => $validated['jenis_acara'] ?? null,
            'catatan'       => $validated['catatan'] ?? null,
            'status'        => 'Pending',
        ]);

        if ($pesanan->email) {
            try {
                $pesanan->notify(new PesananMasukNotification($pesanan));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email konfirmasi pesanan #' . $pesanan->kode_pesanan . ': ' . $e->getMessage());
            }
        }

        return redirect()->back()
            ->with('order_success', true)
            ->with('pesanan', $pesanan);
    }

    /**
     * Menampilkan halaman nota pemesanan berdasarkan kode pesanan.
     */
    public function showNota(string $kode_pesanan)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode_pesanan)->firstOrFail();

        return view('guest.nota', compact('pesanan'));
    }

    /**
     * Menampilkan daftar pesanan masuk di panel admin.
     */
    public function adminOrders()
    {
        $orders = Pesanan::latest('id')->paginate(10);

        return view('admin.pesanan.index', compact('orders'));
    }

    /**
     * Memperbarui status pesanan oleh admin dan mengirim notifikasi email ke pelanggan.
     */
    public function updateOrderStatus(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:Pending,Dikonfirmasi,Diproses,Selesai,Dibatalkan',
        ]);

        $pesanan = Pesanan::findOrFail($id);
        $oldStatus = $pesanan->status;

        $pesanan->update([
            'status' => $validated['status'],
        ]);

        if ($oldStatus !== $pesanan->status && $pesanan->email) {
            try {
                $pesanan->notify(new StatusPesananNotification($pesanan, $oldStatus));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email update status pesanan #' . $pesanan->kode_pesanan . ': ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.pesanan.index')
            ->with('success', 'Status pesanan #' . $pesanan->kode_pesanan . ' berhasil diubah menjadi ' . $pesanan->status . '.');
    }
}