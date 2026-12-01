<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Jastiper;
use App\Models\Merchant;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDataResetController extends Controller
{
    /**
     * Reset seluruh data transaksi keuangan, pesanan, dan ratakan saldo wallet.
     * Sesuai instruksi admin:
     * - Customer diratakan Rp 500.000
     * - Jastiper diratakan Rp 100.000
     * - Toko/Merchant disetel Rp 0
     * - Riwayat pesanan, chat, transaksi, komisi dikosongkan bersih
     */
    public function resetTransactionsAndBalances(Request $request): RedirectResponse
    {
        Schema::disableForeignKeyConstraints();

        // 1. Kosongkan tabel transaksi keuangan
        $financeTables = [
            'wallet_transactions',
            'payments',
            'topups',
            'withdraw_requests',
            'komisi',
            'insurance_transactions',
        ];

        foreach ($financeTables as $tbl) {
            if (Schema::hasTable($tbl)) {
                DB::table($tbl)->truncate();
            }
        }

        // 2. Kosongkan riwayat pesanan, chat, pengaduan & aktivitas
        $orderTables = [
            'order_items',
            'order_addons',
            'order_cancellation_logs',
            'order_price_adjustments',
            'ratings',
            'reports',
            'offers',
            'chats',
            'orders',
            'cart_items',
            'carts',
            'support_messages',
            'support_conversations',
            'activity_logs',
        ];

        foreach ($orderTables as $tbl) {
            if (Schema::hasTable($tbl)) {
                DB::table($tbl)->truncate();
            }
        }

        // 3. Reset auto-increment
        $allResetTables = array_merge($financeTables, $orderTables);
        foreach ($allResetTables as $tbl) {
            if (Schema::hasTable($tbl)) {
                try {
                    if (DB::getDriverName() === 'mysql') {
                        DB::statement("ALTER TABLE `{$tbl}` AUTO_INCREMENT = 1;");
                    }
                } catch (\Throwable $e) {
                    // Ignore on sqlite or engines that don't support ALTER AUTO_INCREMENT
                }
            }
        }

        // 4. Ratakan saldo wallet
        // A. Customer: Semua disetel ke Rp 500.000
        $customers = Customer::all();
        foreach ($customers as $c) {
            $wallet = Wallet::firstOrCreate(
                ['owner_role' => 'customer', 'owner_id' => $c->id],
                ['balance' => 0]
            );
            $wallet->update(['balance' => 500000.00]);

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'kredit',
                'amount' => 500000.00,
                'source' => 'initial_balance',
                'reference_order_id' => null,
                'description' => 'Saldo Awal Akun Customer (Rp 500.000)',
            ]);
        }

        // B. Jastiper: Semua disetel ke Rp 100.000
        $jastipers = Jastiper::all();
        foreach ($jastipers as $j) {
            $wallet = Wallet::firstOrCreate(
                ['owner_role' => 'jastiper', 'owner_id' => $j->id],
                ['balance' => 0]
            );
            $wallet->update(['balance' => 100000.00]);

            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'kredit',
                'amount' => 100000.00,
                'source' => 'initial_balance',
                'reference_order_id' => null,
                'description' => 'Saldo Awal Mitra Jastiper (Rp 100.000)',
            ]);
        }

        // C. Merchant: Semua disetel ke Rp 0
        $merchants = Merchant::all();
        foreach ($merchants as $m) {
            $wallet = Wallet::firstOrCreate(
                ['owner_role' => 'merchant', 'owner_id' => $m->id],
                ['balance' => 0]
            );
            $wallet->update(['balance' => 0.00]);
        }

        Schema::enableForeignKeyConstraints();

        return redirect()->back()->with('success', 'Reset Data Berhasil! Riwayat transaksi & pesanan telah dibersihkan. Saldo Customer diratakan Rp 500.000, Jastiper Rp 100.000, dan Toko Rp 0.');
    }
}
