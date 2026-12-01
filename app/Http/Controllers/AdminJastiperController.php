<?php

namespace App\Http\Controllers;

use App\Models\Jastiper;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminJastiperController extends Controller
{
    /**
     * Menampilkan daftar data mitra Jastiper (Driver).
     */
    public function index(Request $request)
    {
        $search = trim($request->query('search', ''));
        $workStatus = $request->query('work_status', 'all');
        $verificationStatus = $request->query('verification_status', 'all');
        $wilayahId = $request->query('wilayah_id', 'all');

        $query = Jastiper::with(['wilayah', 'wallet', 'badge'])
            ->withCount([
                'orders as total_orders_count',
                'orders as completed_orders_count' => function ($q) {
                    $q->where('status', 'selesai');
                },
                'orders as active_orders_count' => function ($q) {
                    $q->whereNotIn('status', ['selesai', 'dibatalkan', 'bermasalah']);
                },
                'ratings'
            ])
            ->withAvg('ratings', 'rating')
            ->latest();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('checkin_location', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        if ($workStatus !== 'all' && in_array($workStatus, ['tersedia', 'standby', 'offline'], true)) {
            $query->where('work_status', $workStatus);
        }

        if ($verificationStatus === 'pending' || $verificationStatus === 'menunggu') {
            $query->whereIn('verification_status', ['pending', 'menunggu', 'belum']);
        } elseif ($verificationStatus !== 'all' && in_array($verificationStatus, ['approved', 'rejected'], true)) {
            $query->where('verification_status', $verificationStatus);
        }

        if ($wilayahId !== 'all' && !empty($wilayahId)) {
            $query->where('wilayah_id', $wilayahId);
        }

        $jastipers = $query->paginate(15)->withQueryString();

        $wilayahList = Wilayah::all();
        $totalJastiperCount = Jastiper::count();
        $totalApprovedCount = Jastiper::where('verification_status', 'approved')->count();
        $totalOnlineCount = Jastiper::where('verification_status', 'approved')
            ->whereIn('work_status', ['tersedia', 'standby'])
            ->count();
        $totalJastiperBalance = (float) Wallet::where('owner_role', 'jastiper')->sum('balance');

        return view('admin.jastipers.index', compact(
            'jastipers',
            'wilayahList',
            'search',
            'workStatus',
            'verificationStatus',
            'wilayahId',
            'totalJastiperCount',
            'totalApprovedCount',
            'totalOnlineCount',
            'totalJastiperBalance'
        ));
    }

    /**
     * Cetak Laporan Data Mitra Jastiper Perusahaan (Print/PDF).
     */
    public function print(Request $request)
    {
        $search = trim($request->query('search', ''));
        $workStatus = $request->query('work_status', 'all');
        $verificationStatus = $request->query('verification_status', 'all');
        $wilayahId = $request->query('wilayah_id', 'all');

        $query = Jastiper::with(['wilayah', 'wallet', 'badge'])
            ->withCount([
                'orders as total_orders_count',
                'orders as completed_orders_count' => function ($q) {
                    $q->where('status', 'selesai');
                },
                'orders as active_orders_count' => function ($q) {
                    $q->whereNotIn('status', ['selesai', 'dibatalkan', 'bermasalah']);
                },
                'ratings'
            ])
            ->withAvg('ratings', 'rating')
            ->latest();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('checkin_location', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        if ($workStatus !== 'all' && in_array($workStatus, ['tersedia', 'standby', 'offline'], true)) {
            $query->where('work_status', $workStatus);
        }

        if ($verificationStatus === 'pending' || $verificationStatus === 'menunggu') {
            $query->whereIn('verification_status', ['pending', 'menunggu', 'belum']);
        } elseif ($verificationStatus !== 'all' && in_array($verificationStatus, ['approved', 'rejected'], true)) {
            $query->where('verification_status', $verificationStatus);
        }

        if ($wilayahId !== 'all' && !empty($wilayahId)) {
            $query->where('wilayah_id', $wilayahId);
        }

        $jastipers = $query->limit(500)->get();

        $wilayahList = Wilayah::all();
        $totalJastiperCount = Jastiper::count();
        $totalApprovedCount = Jastiper::where('verification_status', 'approved')->count();
        $totalOnlineCount = Jastiper::where('verification_status', 'approved')
            ->whereIn('work_status', ['tersedia', 'standby'])
            ->count();
        $totalJastiperBalance = (float) Wallet::where('owner_role', 'jastiper')->sum('balance');

        return view('admin.jastipers.print', compact(
            'jastipers',
            'wilayahList',
            'search',
            'workStatus',
            'verificationStatus',
            'wilayahId',
            'totalJastiperCount',
            'totalApprovedCount',
            'totalOnlineCount',
            'totalJastiperBalance'
        ));
    }

    /**
     * Download format template CSV untuk import data mitra jastiper.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_jastiper.csv"',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($handle, ['nama', 'no_hp', 'wilayah', 'radius_km', 'password', 'saldo_awal']);
            fputcsv($handle, ['Ahmad Fauzi', '085678901001', 'Sidoarjo', '10', '123456', '100000']);
            fputcsv($handle, ['Rizky Pratama', '085678901002', 'Surabaya Kota', '15', '', '100000']);
            fputcsv($handle, ['Doni Setiawan', '085678901003', 'Malang Kota', '12', 'pass123', '0']);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Import data mitra jastiper dari file CSV secara massal.
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ], [
            'csv_file.required' => 'Silakan pilih file CSV mitra jastiper terlebih dahulu.',
            'csv_file.mimes' => 'Format file harus berupa CSV (.csv atau .txt).',
            'csv_file.max' => 'Ukuran file CSV maksimal 5MB.',
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        $handle = fopen($path, 'r');
        if (!$handle) {
            return back()->with('error', 'Gagal membuka file CSV yang diunggah.');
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

        $allWilayah = Wilayah::all();
        $defaultWilayahId = $allWilayah->first()?->id ?? 1;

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
                $wilayahRaw = $data['wilayah'] ?? $data['area'] ?? $data['kota'] ?? '';
                $radiusKm = isset($data['radiuskm']) ? (float)$data['radiuskm'] : (isset($data['radius']) ? (float)$data['radius'] : 10.00);
                $password = $data['password'] ?? $data['katasandi'] ?? '123456';

                $rawSaldo = $data['saldoawal'] ?? $data['saldo'] ?? $data['balance'] ?? '0';
                $saldoAwal = (float) str_replace(['Rp', '.', ' '], '', $rawSaldo);

                if (empty($name) || empty($phone)) {
                    $skippedCount++;
                    $errors[] = "Baris #{$rowNum}: Nama atau nomor HP kosong.";
                    continue;
                }

                $phoneClean = preg_replace('/[^0-9]/', '', $phone);
                if (str_starts_with($phoneClean, '62')) {
                    $phoneClean = '0' . substr($phoneClean, 2);
                }

                if (strlen($phoneClean) < 8) {
                    $skippedCount++;
                    $errors[] = "Baris #{$rowNum}: Nomor HP {$phone} tidak valid (terlalu pendek).";
                    continue;
                }

                if (Jastiper::where('phone_number', $phoneClean)->exists()) {
                    $skippedCount++;
                    $errors[] = "Baris #{$rowNum}: Nomor {$phoneClean} ({$name}) sudah terdaftar.";
                    continue;
                }

                // Matching wilayah
                $matchedWilayahId = $defaultWilayahId;
                if (!empty($wilayahRaw)) {
                    if (is_numeric($wilayahRaw) && $allWilayah->contains('id', (int)$wilayahRaw)) {
                        $matchedWilayahId = (int)$wilayahRaw;
                    } else {
                        $found = $allWilayah->first(function ($w) use ($wilayahRaw) {
                            return stripos($w->name, $wilayahRaw) !== false || stripos($wilayahRaw, $w->name) !== false;
                        });
                        if ($found) {
                            $matchedWilayahId = $found->id;
                        }
                    }
                }

                // Buat akun mitra jastiper
                // Sesuai revisi client: akun login langsung dibuat dari file CSV,
                // status verifikasi disetel 'menunggu' (tetap butuh verifikasi ulang agar aktif mengambil pesanan)
                $jastiper = Jastiper::create([
                    'name' => $name,
                    'phone_number' => $phoneClean,
                    'password' => Hash::make(empty($password) ? '123456' : $password),
                    'wilayah_id' => $matchedWilayahId,
                    'radius_km' => $radiusKm > 0 ? $radiusKm : 10.00,
                    'verification_status' => 'menunggu',
                    'is_available' => false,
                    'work_status' => 'offline',
                ]);

                // Buat dompet Jastiper
                $wallet = Wallet::firstOrCreate(
                    ['owner_role' => 'jastiper', 'owner_id' => $jastiper->id],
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
                        'description' => 'Saldo Awal Mitra Jastiper (Import CSV)',
                    ]);
                }

                $importedCount++;
            }

            fclose($handle);
            DB::commit();

            $msg = "Berhasil mengimpor {$importedCount} akun mitra jastiper baru. Akun sudah dapat login, dan status verifikasi disetel 'Menunggu Verifikasi'.";
            if ($skippedCount > 0) {
                $msg .= " ({$skippedCount} data dilewati karena nomor HP sudah terdaftar atau tidak lengkap).";
            }

            return back()->with('success', $msg)->with('import_errors', array_slice($errors, 0, 10));
        } catch (\Throwable $e) {
            DB::rollBack();
            if (is_resource($handle)) {
                fclose($handle);
            }
            return back()->with('error', 'Terjadi kesalahan saat memproses CSV Jastiper: ' . $e->getMessage());
        }
    }
}
