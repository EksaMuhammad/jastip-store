@extends('layouts.support')

@section('title', 'Mutasi Saldo Merchant - ' . $merchant->name)

@section('content')
<div class="min-h-screen bg-slate-50 flex">

    <!-- UNIFIED LEFT SIDEBAR -->
    @include('layouts.admin-sidebar')

    <div class="flex-1 flex flex-col min-w-0 min-h-screen">
        <!-- Top Navbar -->
        <header class="h-20 bg-white/80 backdrop-blur-md border-b border-slate-200 flex items-center justify-between px-6 sticky top-0 z-10">
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.merchants.index') }}" class="p-2 text-slate-500 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition flex items-center gap-1.5 text-xs font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    <span>Kembali ke Daftar Merchant</span>
                </a>
                <span class="px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-700 uppercase tracking-wider font-mono">Riwayat Keuangan Toko</span>
            </div>
            <div class="flex items-center gap-4">
                <div class="hidden sm:flex items-center gap-3 px-4 py-2 rounded-full bg-slate-50 border border-slate-100">
                    <div class="w-8 h-8 rounded-full bg-slate-800 flex items-center justify-center">
                        <span class="text-white text-xs font-bold">AD</span>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-bold text-slate-800">{{ auth()->guard('admin')->user()->name }}</p>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-6 lg:p-10">
            <div class="max-w-5xl mx-auto space-y-8">
                <!-- Merchant Profile Header -->
                <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                    <div class="flex items-center gap-4">
                        @if($merchant->image)
                            <img src="{{ $merchant->image }}" class="w-16 h-16 rounded-2xl object-cover bg-slate-100 border border-slate-200 shadow-sm">
                        @else
                            <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center font-black text-2xl text-slate-500 border border-slate-200 shadow-sm">
                                {{ strtoupper(substr($merchant->name, 0, 2)) }}
                            </div>
                        @endif
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h1 class="text-xl font-black text-slate-900">{{ $merchant->name }}</h1>
                                @if($merchant->isConfiguredAndActive())
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider">
                                        ✓ Non-Tunai (Cashless Aktif)
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase tracking-wider">
                                        Talangan Kasir Jastiper
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-1 max-w-xl">{{ $merchant->address }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                Kategori: <b>{{ $merchant->type === 'food' ? 'Kuliner / Food' : 'Minimarket / Mart' }}</b> • Email: <b>{{ $merchant->email ?? 'Belum disetel' }}</b>
                            </p>
                        </div>
                    </div>

                    <!-- Saldo Card -->
                    <div class="bg-gradient-to-br from-emerald-500/10 via-white to-white p-5 rounded-2xl border-2 border-emerald-300 min-w-[240px]">
                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-800">Saldo Dompet Toko</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">Rp{{ number_format($wallet->balance, 0, ',', '.') }}</p>
                        <p class="text-[10px] text-slate-400 mt-1">Dana mengendap hasil penjualan</p>
                    </div>
                </div>

                <!-- Transaction List -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="font-display font-black text-base text-slate-900">Riwayat Mutasi Saldo & Penjualan</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Daftar transaksi masuk dan mutasi saldo dompet milik {{ $merchant->name }}</p>
                        </div>
                        <span class="text-xs font-bold text-slate-400">Total {{ $transactions->total() }} catatan</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3">Waktu</th>
                                    <th class="px-5 py-3">Order Terkait</th>
                                    <th class="px-5 py-3">Keterangan / Sumber</th>
                                    <th class="px-5 py-3 text-right">Nominal</th>
                                    <th class="px-5 py-3 text-center">Tipe</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($transactions as $tx)
                                    <tr class="hover:bg-slate-50/50 transition">
                                        <td class="px-5 py-4 whitespace-nowrap text-slate-500 font-mono text-[11px]">
                                            {{ $tx->created_at->format('d M Y, H:i:s') }}
                                        </td>
                                        <td class="px-5 py-4 font-bold text-slate-900 whitespace-nowrap">
                                            @if($tx->reference_order_id)
                                                <a href="{{ route('admin.dashboard', ['search' => $tx->reference_order_id]) }}" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono text-[11px] font-bold transition">
                                                    Order #{{ $tx->reference_order_id }}
                                                </a>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-slate-700">
                                            <p class="font-bold text-slate-800">{{ $tx->description ?: ($tx->source === 'merchant_sales' ? 'Hasil penjualan pesanan' : $tx->source) }}</p>
                                            <p class="text-[10px] text-slate-400 font-mono">Kode: {{ $tx->source }}</p>
                                        </td>
                                        <td class="px-5 py-4 text-right font-black whitespace-nowrap {{ $tx->type === 'kredit' ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $tx->type === 'kredit' ? '+' : '-' }}Rp{{ number_format($tx->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="px-5 py-4 text-center whitespace-nowrap">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $tx->type === 'kredit' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                {{ $tx->type }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-12 text-center text-slate-400">
                                            <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-2 text-xl">
                                                💳
                                            </div>
                                            <p class="font-bold text-slate-700 text-sm">Belum Ada Transaksi</p>
                                            <p class="text-xs text-slate-400 mt-1">Belum ada dana penjualan pesanan yang masuk ke dompet merchant ini.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($transactions->hasPages())
                        <div class="p-4 border-t border-slate-100">
                            {{ $transactions->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </main>
    </div>
</div>
@endsection

