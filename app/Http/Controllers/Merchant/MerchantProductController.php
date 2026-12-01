<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MerchantProductController extends Controller
{
    public function index(Request $request)
    {
        $merchant = Auth::guard('merchant')->user();

        $query = $merchant->products()->with('category')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'ready') {
                $query->where('is_available', true);
            } elseif ($request->status === 'empty') {
                $query->where('is_available', false);
            }
        }

        $categories = Category::where('type', $merchant->type)
            ->where(function ($q) use ($merchant) {
                $q->whereNull('merchant_id')->orWhere('merchant_id', $merchant->id);
            })
            ->orderBy('name')
            ->get();

        $products = $query->paginate(12)->withQueryString();

        return view('merchant.products.index', compact('merchant', 'products', 'categories'));
    }

    public function create()
    {
        $merchant = Auth::guard('merchant')->user();
        $categories = Category::where('type', $merchant->type)
            ->where(function ($q) use ($merchant) {
                $q->whereNull('merchant_id')->orWhere('merchant_id', $merchant->id);
            })
            ->orderBy('name')
            ->get();

        return view('merchant.products.create', compact('merchant', 'categories'));
    }

    public function store(Request $request)
    {
        $merchant = Auth::guard('merchant')->user();
        $markupPercent = (float) app(\App\Services\TariffService::class)->get('merchant_markup_percent', 10);

        foreach (['estimated_price', 'price', 'discount_price', 'hpp_price', 'discount_hpp_price'] as $field) {
            if ($request->filled($field)) {
                $cleaned = preg_replace('/[^\d]/', '', (string) $request->input($field));
                $request->merge([$field => $cleaned !== '' ? $cleaned : null]);
            }
        }

        // Support both estimated_price and price field names
        if (!$request->filled('estimated_price') && $request->filled('price')) {
            $request->merge(['estimated_price' => $request->input('price')]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable',
            'new_category_name' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'estimated_price' => 'required|numeric|min:1',
            'discount_price' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'is_available' => 'nullable|boolean',
            'is_flash_sale' => 'nullable|boolean',
        ], [
            'estimated_price.required' => 'Harga jual menu / produk wajib diisi.',
            'estimated_price.min' => 'Harga jual minimal Rp 1.',
        ]);

        $estimatedPrice = (float) $validated['estimated_price'];
        $discountPrice = !empty($validated['discount_price']) ? (float) $validated['discount_price'] : null;

        if ($discountPrice !== null && $discountPrice >= $estimatedPrice) {
            return back()->withInput()->withErrors(['discount_price' => 'Harga diskon/promo harus lebih rendah dari harga normal.']);
        }

        // Hitung untung bersih / hak toko di belakang layar: Harga Jual dikurangi persenan markup
        $hppPrice = (float) round($estimatedPrice * (1 - ($markupPercent / 100)), 2);
        $discountHppPrice = $discountPrice !== null ? (float) round($discountPrice * (1 - ($markupPercent / 100)), 2) : null;

        $validated['estimated_price'] = $estimatedPrice;
        $validated['discount_price'] = $discountPrice;
        $validated['hpp_price'] = $hppPrice;
        $validated['discount_hpp_price'] = $discountHppPrice;
        $validated['is_auto_markup'] = false;

        // Handle on-the-fly category creation by merchant
        if ($request->filled('new_category_name')) {
            $catName = trim($request->new_category_name);
            $newCat = Category::firstOrCreate(
                ['name' => $catName, 'type' => $merchant->type, 'merchant_id' => $merchant->id]
            );
            $validated['category_id'] = $newCat->id;
        } elseif ($request->filled('category_id')) {
            $validated['category_id'] = $request->category_id;
        } else {
            $validated['category_id'] = null;
        }

        $validated['merchant_id'] = $merchant->id;
        $validated['is_available'] = $request->has('is_available');
        $validated['is_flash_sale'] = $request->has('is_flash_sale');

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $validated['image'] = '/storage/' . $path;
        }

        Product::create($validated);

        return redirect()->route('merchant.products.index')->with('success', 'Produk berhasil ditambahkan dan langsung aktif di katalog toko customer!');
    }

    public function edit(Product $product)
    {
        $merchant = Auth::guard('merchant')->user();

        if ($product->merchant_id !== $merchant->id) {
            abort(403, 'Akses tidak sah ke produk ini.');
        }

        $categories = Category::where('type', $merchant->type)
            ->where(function ($q) use ($merchant) {
                $q->whereNull('merchant_id')->orWhere('merchant_id', $merchant->id);
            })
            ->orderBy('name')
            ->get();

        return view('merchant.products.edit', compact('merchant', 'product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $merchant = Auth::guard('merchant')->user();

        if ($product->merchant_id !== $merchant->id) {
            abort(403, 'Akses tidak sah ke produk ini.');
        }

        $markupPercent = (float) app(\App\Services\TariffService::class)->get('merchant_markup_percent', 10);

        foreach (['estimated_price', 'price', 'discount_price', 'hpp_price', 'discount_hpp_price'] as $field) {
            if ($request->filled($field)) {
                $cleaned = preg_replace('/[^\d]/', '', (string) $request->input($field));
                $request->merge([$field => $cleaned !== '' ? $cleaned : null]);
            }
        }

        if (!$request->filled('estimated_price') && $request->filled('price')) {
            $request->merge(['estimated_price' => $request->input('price')]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable',
            'new_category_name' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'estimated_price' => 'required|numeric|min:1',
            'discount_price' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'is_available' => 'nullable|boolean',
            'is_flash_sale' => 'nullable|boolean',
        ], [
            'estimated_price.required' => 'Harga jual menu / produk wajib diisi.',
            'estimated_price.min' => 'Harga jual minimal Rp 1.',
        ]);

        $estimatedPrice = (float) $validated['estimated_price'];
        $discountPrice = !empty($validated['discount_price']) ? (float) $validated['discount_price'] : null;

        if ($discountPrice !== null && $discountPrice >= $estimatedPrice) {
            return back()->withInput()->withErrors(['discount_price' => 'Harga diskon/promo harus lebih rendah dari harga normal.']);
        }

        // Hitung untung bersih / hak toko di belakang layar: Harga Jual dikurangi persenan markup
        $hppPrice = (float) round($estimatedPrice * (1 - ($markupPercent / 100)), 2);
        $discountHppPrice = $discountPrice !== null ? (float) round($discountPrice * (1 - ($markupPercent / 100)), 2) : null;

        $validated['estimated_price'] = $estimatedPrice;
        $validated['discount_price'] = $discountPrice;
        $validated['hpp_price'] = $hppPrice;
        $validated['discount_hpp_price'] = $discountHppPrice;
        $validated['is_auto_markup'] = false;

        // Handle on-the-fly category creation by merchant
        if ($request->filled('new_category_name')) {
            $catName = trim($request->new_category_name);
            $newCat = Category::firstOrCreate(
                ['name' => $catName, 'type' => $merchant->type, 'merchant_id' => $merchant->id]
            );
            $validated['category_id'] = $newCat->id;
        } elseif ($request->filled('category_id')) {
            $validated['category_id'] = $request->category_id;
        } else {
            $validated['category_id'] = null;
        }

        $validated['is_available'] = $request->has('is_available');
        $validated['is_flash_sale'] = $request->has('is_flash_sale');

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $validated['image'] = '/storage/' . $path;
        }

        $product->update($validated);

        return redirect()->route('merchant.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function toggleStatus(Product $product)
    {
        $merchant = Auth::guard('merchant')->user();

        if ($product->merchant_id !== $merchant->id) {
            abort(403, 'Akses tidak sah ke produk ini.');
        }

        $product->is_available = !$product->is_available;
        $product->save();

        $statusText = $product->is_available ? 'Ready (Tersedia)' : 'Habis (Kosong)';
        return back()->with('success', "Status produk '{$product->name}' diubah menjadi {$statusText}.");
    }

    public function destroy(Product $product)
    {
        $merchant = Auth::guard('merchant')->user();

        if ($product->merchant_id !== $merchant->id) {
            abort(403, 'Akses tidak sah ke produk ini.');
        }

        $product->delete();

        return redirect()->route('merchant.products.index')->with('success', 'Produk berhasil dihapus dari katalog toko Anda.');
    }

    /**
     * Download format template CSV untuk import produk toko.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_produk_toko.csv"',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['nama_produk', 'harga', 'kategori', 'deskripsi', 'harga_diskon', 'status']);
            fputcsv($handle, ['Mie Hompimpa Level 1', '12000', 'Mie Pedas', 'Mie pedas manis dengan taburan ayam cincang dan pangsit', '', 'ready']);
            fputcsv($handle, ['Pangsit Goreng Isi 5', '14000', 'Dimsum', 'Pangsit goreng renyah isi ayam udang khas resto', '12000', 'ready']);
            fputcsv($handle, ['Es Teh Manis Jumbo', '5000', 'Minuman', 'Teh melati manis segar ukuran jumbo', '', 'ready']);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Import produk massal dari file CSV ke katalog toko.
     */
    public function importCsv(Request $request)
    {
        $merchant = Auth::guard('merchant')->user();

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ], [
            'csv_file.required' => 'Silakan pilih file CSV produk terlebih dahulu.',
            'csv_file.mimes' => 'Format file harus berupa CSV (.csv atau .txt).',
            'csv_file.max' => 'Ukuran file CSV maksimal 5MB.',
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        $handle = fopen($path, 'r');
        if (!$handle) {
            return back()->with('error', 'Gagal membaca file CSV produk yang diunggah.');
        }

        $firstLine = fgets($handle);
        $bom = pack('H*', 'EFBBBF');
        $firstLine = preg_replace("/^$bom/", '', $firstLine);
        $delimiter = (str_contains($firstLine, ';') && !str_contains($firstLine, ',')) ? ';' : ',';
        rewind($handle);

        $headers = null;
        $importedCount = 0;
        $skippedCount = 0;
        $errors = [];
        $rowNum = 0;

        $markupPercent = (float) app(\App\Services\TariffService::class)->get('merchant_markup_percent', 10);

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle, 4096, $delimiter)) !== false) {
                $rowNum++;
                if (empty($row) || (count($row) === 1 && trim((string)$row[0]) === '')) {
                    continue;
                }

                if (!$headers) {
                    $row[0] = preg_replace("/^$bom/", '', (string)$row[0]);
                    $headers = array_map(function ($h) {
                        return strtolower(trim(str_replace([' ', '_', '-'], '', (string)$h)));
                    }, $row);
                    continue;
                }

                $data = [];
                foreach ($headers as $index => $colName) {
                    $data[$colName] = isset($row[$index]) ? trim((string)$row[$index]) : '';
                }

                $name = $data['namaproduk'] ?? $data['nama'] ?? $data['produk'] ?? $data['name'] ?? '';
                $rawPrice = $data['harga'] ?? $data['hargajual'] ?? $data['price'] ?? $data['estimatedprice'] ?? '';
                $catName = $data['kategori'] ?? $data['category'] ?? $data['kategoriproduk'] ?? '';
                $description = $data['deskripsi'] ?? $data['description'] ?? $data['keterangan'] ?? '';
                $rawDiscount = $data['hargadiskon'] ?? $data['diskon'] ?? $data['discountprice'] ?? '';
                $statusRaw = strtolower($data['status'] ?? $data['ketersediaan'] ?? 'ready');

                if (empty($name)) {
                    $skippedCount++;
                    $errors[] = "Baris #{$rowNum}: Nama produk tidak boleh kosong.";
                    continue;
                }

                $cleanedPrice = preg_replace('/[^\d]/', '', (string)$rawPrice);
                $estimatedPrice = (float)$cleanedPrice;

                if ($estimatedPrice <= 0) {
                    $skippedCount++;
                    $errors[] = "Baris #{$rowNum}: Harga jual untuk '{$name}' tidak valid (minimal Rp 1).";
                    continue;
                }

                $discountPrice = null;
                if (!empty($rawDiscount)) {
                    $cleanedDiscount = preg_replace('/[^\d]/', '', (string)$rawDiscount);
                    if ($cleanedDiscount !== '') {
                        $parsedDiscount = (float)$cleanedDiscount;
                        if ($parsedDiscount > 0 && $parsedDiscount < $estimatedPrice) {
                            $discountPrice = $parsedDiscount;
                        }
                    }
                }

                // Otomatis cari atau buat kategori baru untuk toko ini
                $categoryId = null;
                if (!empty($catName)) {
                    $category = Category::firstOrCreate(
                        ['name' => $catName, 'type' => $merchant->type, 'merchant_id' => $merchant->id]
                    );
                    $categoryId = $category->id;
                }

                // Hitung hak bersih / HPP toko otomatis di balik layar
                $hppPrice = (float) round($estimatedPrice * (1 - ($markupPercent / 100)), 2);
                $discountHppPrice = $discountPrice !== null ? (float) round($discountPrice * (1 - ($markupPercent / 100)), 2) : null;

                $isAvailable = !in_array($statusRaw, ['habis', 'empty', 'kosong', '0', 'false', 'off'], true);

                Product::create([
                    'merchant_id' => $merchant->id,
                    'category_id' => $categoryId,
                    'name' => $name,
                    'description' => !empty($description) ? $description : null,
                    'estimated_price' => $estimatedPrice,
                    'discount_price' => $discountPrice,
                    'hpp_price' => $hppPrice,
                    'discount_hpp_price' => $discountHppPrice,
                    'is_auto_markup' => false,
                    'is_available' => $isAvailable,
                    'is_flash_sale' => false,
                ]);

                $importedCount++;
            }

            fclose($handle);
            DB::commit();

            $msg = "Berhasil mengimpor {$importedCount} produk baru ke katalog toko Anda.";
            if ($skippedCount > 0) {
                $msg .= " ({$skippedCount} baris dilewati karena nama atau harga kosong/tidak valid).";
            }

            return redirect()->route('merchant.products.index')->with('success', $msg)->with('import_errors', array_slice($errors, 0, 10));
        } catch (\Throwable $e) {
            DB::rollBack();
            if (is_resource($handle)) {
                fclose($handle);
            }
            return back()->with('error', 'Terjadi kesalahan saat memproses file CSV produk: ' . $e->getMessage());
        }
    }
}
