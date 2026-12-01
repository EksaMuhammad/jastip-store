<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminCustomerController extends Controller
{
    /**
     * Menampilkan daftar data pelanggan (Customer).
     */
    public function index(Request $request)
    {
        $search = trim($request->query('search', ''));
        $hasOrders = $request->query('has_orders', 'all');

        $query = Customer::with(['wallet'])
            ->withCount(['orders', 'ratings'])
            ->withSum(['orders as total_spent' => function ($q) {
                $q->where('status', 'selesai');
            }], 'agreed_fare')
            ->latest();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        if ($hasOrders === 'yes') {
            $query->has('orders');
        } elseif ($hasOrders === 'no') {
            $query->doesntHave('orders');
        }

        $customers = $query->paginate(15)->withQueryString();

        $totalCustomersCount = Customer::count();
        $activeCustomersCount = Customer::has('orders')->count();

        return view('admin.customers.index', compact(
            'customers', 
            'search', 
            'hasOrders',
            'totalCustomersCount',
            'activeCustomersCount'
        ));
    }

    /**
     * Cetak Laporan Data Pelanggan Perusahaan (Print/PDF).
     */
    public function print(Request $request)
    {
        $search = trim($request->query('search', ''));
        $hasOrders = $request->query('has_orders', 'all');

        $query = Customer::with(['wallet'])
            ->withCount(['orders', 'ratings'])
            ->withSum(['orders as total_spent' => function ($q) {
                $q->where('status', 'selesai');
            }], 'agreed_fare')
            ->latest();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        if ($hasOrders === 'yes') {
            $query->has('orders');
        } elseif ($hasOrders === 'no') {
            $query->doesntHave('orders');
        }

        $customers = $query->limit(500)->get();
        $totalCustomersCount = Customer::count();
        $activeCustomersCount = Customer::has('orders')->count();

        return view('admin.customers.print', compact(
            'customers',
            'search',
            'hasOrders',
            'totalCustomersCount',
            'activeCustomersCount'
        ));
    }

    /**
     * Download format template CSV untuk import data pelanggan.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_pelanggan.csv"',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($handle, ['nama', 'no_hp', 'password', 'saldo_awal']);
            fputcsv($handle, ['Budi Santoso', '081234567001', '123456', '500000']);
            fputcsv($handle, ['Dewi Anggraini', '081234567002', '', '500000']);
            fputcsv($handle, ['Rahmat Hidayat', '081234567003', 'secret123', '0']);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Import data pelanggan dari file CSV secara massal.
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ], [
            'csv_file.required' => 'Silakan pilih file CSV pelanggan terlebih dahulu.',
            'csv_file.mimes' => 'Format file harus berupa CSV (.csv atau .txt).',
            'csv_file.max' => 'Ukuran file CSV maksimal 5MB.',
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        $handle = fopen($path, 'r');
        if (!$handle) {
            return back()->with('error', 'Gagal membuka file CSV yang diunggah.');
        }

        // Deteksi delimiter (koma atau titik koma)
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

                $name = $data['nama'] ?? $data['name'] ?? $data['namalengkap'] ?? '';
                $phone = $data['nohp'] ?? $data['phonenumber'] ?? $data['nomorhp'] ?? $data['telepon'] ?? $data['phone'] ?? '';
                $password = $data['password'] ?? $data['katasandi'] ?? '123456';
                
                $rawSaldo = $data['saldoawal'] ?? $data['saldo'] ?? $data['balance'] ?? '0';
                $saldoAwal = (float) str_replace(['Rp', '.', ' '], '', $rawSaldo);

                if (empty($name) || empty($phone)) {
                    $skippedCount++;
                    $errors[] = "Baris #{$rowNum}: Nama atau nomor HP kosong.";
                    continue;
                }

                // Normalisasi nomor HP
                $phoneClean = preg_replace('/[^0-9]/', '', $phone);
                if (str_starts_with($phoneClean, '62')) {
                    $phoneClean = '0' . substr($phoneClean, 2);
                }

                if (strlen($phoneClean) < 8) {
                    $skippedCount++;
                    $errors[] = "Baris #{$rowNum}: Nomor HP {$phone} tidak valid (terlalu pendek).";
                    continue;
                }

                // Cek duplikasi nomor HP
                if (Customer::where('phone_number', $phoneClean)->exists()) {
                    $skippedCount++;
                    $errors[] = "Baris #{$rowNum}: Nomor {$phoneClean} ({$name}) sudah terdaftar.";
                    continue;
                }

                // Simpan Customer
                $customer = Customer::create([
                    'name' => $name,
                    'phone_number' => $phoneClean,
                    'password' => Hash::make(empty($password) ? '123456' : $password),
                    'is_online' => false,
                ]);

                // Buat dompet Customer
                $wallet = Wallet::firstOrCreate(
                    ['owner_role' => 'customer', 'owner_id' => $customer->id],
                    ['balance' => 0]
                );

                if ($saldoAwal > 0) {
                    $wallet->update(['balance' => $saldoAwal]);
                    WalletTransaction::create([
                        'wallet_id' => $wallet->id,
                        'type' => 'kredit',
                        'amount' => $saldoAwal,
                        'source' => 'initial_balance',
                        'reference_order_id' => null,
                        'description' => 'Saldo Awal Akun Customer (Import CSV)',
                    ]);
                }

                $importedCount++;
            }

            fclose($handle);
            DB::commit();

            $msg = "Berhasil mengimpor {$importedCount} akun pelanggan baru.";
            if ($skippedCount > 0) {
                $msg .= " ({$skippedCount} data dilewati karena nomor HP sudah terdaftar atau tidak lengkap).";
            }

            return back()->with('success', $msg)->with('import_errors', array_slice($errors, 0, 10));
        } catch (\Throwable $e) {
            DB::rollBack();
            if (is_resource($handle)) {
                fclose($handle);
            }
            return back()->with('error', 'Terjadi kesalahan saat memproses CSV: ' . $e->getMessage());
        }
    }
}
