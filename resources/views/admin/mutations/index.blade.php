@extends('layouts.support')

@section('title', 'Master Data Mutasi Keseluruhan - Admin Portal')

@section('content')
<!-- Full-viewport Admin Wrapper -->
<div class="flex min-h-screen bg-[#F3F4F6]">
    
    <!-- UNIFIED LEFT SIDEBAR -->
    @include('layouts.admin-sidebar')

    <!-- RIGHT CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0">
        
        <!-- Top Nav Bar -->
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6 lg:px-8 shrink-0 z-40 shadow-xs">
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.dashboard') }}" class="text-slate-500 hover:text-slate-800 text-xs font-bold flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    Dashboard Utama
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-xs font-black text-slate-800">Master Data Mutasi</span>
            </div>

            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Audit Ledger Aktif
                </span>
            </div>
        </header>

        <!-- Main Body Content (Scrollable Container) -->
        <main class="flex-1 overflow-y-auto p-4 lg:p-6 space-y-4">

            <!-- Title, Filter & KPI Cards -->
            <div class="space-y-3">
                <!-- Title & Subtitle Banner -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl lg:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-slate-900 text-white flex items-center justify-center shadow-xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                            </span>
                            Master Data Mutasi Keseluruhan
                        </h1>
                        <p class="text-xs text-slate-500 mt-0.5">Transparansi penuh seluruh riwayat mutasi kredit (uang masuk) & debit (uang keluar) pengguna serta platform.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.mutations.print', request()->query()) }}" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition shadow-2xs flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                            <span>Cetak Laporan / PDF</span>
                        </a>
                        <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition shadow-2xs flex items-center gap-2">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                            Lihat di Dashboard
                        </a>
                    </div>
                </div>

                <!-- CONTROLS: FILTER PERIODE HARI & PENCARIAN (FROZEN) -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-3.5 lg:p-4">
                    <form action="{{ route('admin.mutations.index') }}" method="GET" class="space-y-3">
                        <!-- Single Hidden Days Input for Mutation Filter Form -->
                        <input type="hidden" name="days" id="filter_days_input" value="{{ $days }}">
                        
                        <!-- Top Row: Quick Day Range Selector -->
                        <div>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 mb-2">
                                <label class="text-[11px] font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    Pilih Rentang Hari Mutasi:
                                </label>
                                <span class="text-xs font-semibold text-slate-500">
                                    Sedang Aktif: <strong class="text-slate-900">{{ $daysLabel }}</strong> ({{ number_format($totalCount, 0, ',', '.') }} baris data)
                                </span>
                            </div>

                            <!-- Quick Selection Pills -->
                            <div class="flex flex-wrap items-center gap-1.5 bg-slate-50 p-1.5 rounded-xl border border-slate-200">
                                @foreach([
                                    '1' => 'Hari Ini',
                                    'this_week' => 'Minggu Ini',
                                    '7' => '7 Hari',
                                    '14' => '14 Hari',
                                    'this_month' => 'Bulan Ini',
                                    '30' => '30 Hari',
                                    '60' => '60 Hari',
                                    '90' => '90 Hari',
                                    'all' => 'Semua Riwayat'
                                ] as $dayVal => $dayTitle)
                                    <button type="button" 
                                        onclick="document.getElementById('filter_days_input').value='{{ $dayVal }}'; this.closest('form').submit();"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold transition cursor-pointer {{ $days === (string)$dayVal ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200/80 hover:bg-slate-100' }}">
                                        {{ $dayTitle }}
                                    </button>
                                @endforeach

                                <!-- Custom Numeric Days Input -->
                                <div class="flex items-center gap-1 ml-auto pt-1 sm:pt-0">
                                    <span class="text-[11px] font-bold text-slate-500">Kustom:</span>
                                    <input type="number" id="custom_days_val" min="1" max="365" value="{{ is_numeric($days) && !in_array($days, ['1','3','7','14','30','60','90']) ? $days : '' }}" 
                                        placeholder="Hari" 
                                        onkeydown="if(event.key === 'Enter') { event.preventDefault(); const v = this.value; if(v && v > 0){ document.getElementById('filter_days_input').value = v; this.closest('form').submit(); } }"
                                        class="w-16 px-2 py-0.5 text-xs font-bold text-center border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400">
                                    <span class="text-[11px] font-bold text-slate-500">Hari</span>
                                    <button type="button" 
                                        onclick="const v = document.getElementById('custom_days_val').value; if(v && v > 0) { document.getElementById('filter_days_input').value = v; this.closest('form').submit(); }"
                                        class="px-2.5 py-1 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-lg transition cursor-pointer">
                                        Terapkan
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Row: Filter Dropdowns & Search Input -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-2 border-t border-slate-100">
                            
                            <!-- Filter Tipe / Arus Kas -->
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Arus Mutasi</label>
                                <select name="type" onchange="this.form.submit()" class="w-full text-xs font-medium border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400">
                                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Semua Arus (Kredit & Debit)</option>
                                    <option value="kredit" {{ $type === 'kredit' ? 'selected' : '' }}>Kredit / Uang Masuk (+)</option>
                                    <option value="debit" {{ $type === 'debit' ? 'selected' : '' }}>Debit / Uang Keluar (-)</option>
                                </select>
                            </div>

                            <!-- Filter Role Akun -->
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Entitas / Role</label>
                                <select name="role" onchange="this.form.submit()" class="w-full text-xs font-medium border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400">
                                    <option value="all" {{ $role === 'all' ? 'selected' : '' }}>Semua Pengguna</option>
                                    <option value="customer" {{ $role === 'customer' ? 'selected' : '' }}>Pelanggan (Customer)</option>
                                    <option value="jastiper" {{ $role === 'jastiper' ? 'selected' : '' }}>Mitra Jastiper</option>
                                </select>
                            </div>

                            <!-- Filter Sumber / Kategori -->
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Sumber Transaksi</label>
                                <select name="source" onchange="this.form.submit()" class="w-full text-xs font-medium border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400">
                                    <option value="all" {{ $source === 'all' ? 'selected' : '' }}>Semua Kategori Sumber</option>
                                    @foreach($availableSources as $sKey => $sLabel)
                                        <option value="{{ $sKey }}" {{ $source === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Pencarian Kata Kunci -->
                            <div class="lg:col-span-2">
                                <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Cari Mutasi (Nama, HP, Deskripsi, ID)</label>
                                <div class="flex items-center gap-2">
                                    <div class="relative flex-grow">
                                        <input type="text" name="search" value="{{ $search }}" placeholder="Ketik kata kunci..." 
                                            class="w-full text-xs font-medium border border-slate-200 rounded-xl pl-8 pr-3 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400">
                                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <button type="submit" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition shadow-xs shrink-0">
                                        Filter
                                    </button>
                                    @if($search || $type !== 'all' || $role !== 'all' || $source !== 'all' || $days !== '7')
                                        <a href="{{ route('admin.mutations.index') }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition shrink-0" title="Reset Filter">
                                            Reset
                                        </a>
                                    @endif
                                </div>
                            </div>

                        </div>
                    </form>
                </div>

                <!-- KPI SUMMARY CARDS (PERIODE TERPILIH - FROZEN) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    
                    <!-- Card 1: Total Kredit / Masuk -->
                    <div class="bg-white rounded-2xl border border-emerald-100 p-3.5 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-[9px] font-black uppercase tracking-wider text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                + MUTASI KREDIT (SALDO MASUK)
                            </span>
                            <h3 class="text-lg font-black text-slate-900 mt-1.5">
                                Rp {{ number_format($totalKredit, 0, ',', '.') }}
                            </h3>
                            <p class="text-[10px] text-slate-500 mt-0.5">Top-up & saldo pesanan masuk dompet</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-black text-base border border-emerald-100 shadow-inner">
                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
                        </div>
                    </div>

                    <!-- Card 2: Total Debit / Keluar -->
                    <div class="bg-white rounded-2xl border border-rose-100 p-3.5 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-[9px] font-black uppercase tracking-wider text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-200">
                                - MUTASI DEBIT (SALDO KELUAR)
                            </span>
                            <h3 class="text-lg font-black text-slate-900 mt-1.5">
                                Rp {{ number_format($totalDebit, 0, ',', '.') }}
                            </h3>
                            <p class="text-[10px] text-slate-500 mt-0.5">Withdraw, bayar order & potongan komisi</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-black text-base border border-rose-100 shadow-inner">
                            <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path></svg>
                        </div>
                    </div>

                    <!-- Card 3: Net Mutasi Periode -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-[9px] font-black uppercase tracking-wider text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200">
                                NET PERPUTARAN SALDO
                            </span>
                            <h3 class="text-lg font-black {{ $netMutasi >= 0 ? 'text-emerald-600' : 'text-rose-600' }} mt-1.5">
                                {{ $netMutasi >= 0 ? '+' : '' }}Rp {{ number_format($netMutasi, 0, ',', '.') }}
                            </h3>
                            <p class="text-[10px] text-slate-500 mt-0.5">Net mutasi saldo dompet periode ini</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black text-base border border-indigo-100 shadow-inner">
                            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path></svg>
                        </div>
                    </div>

                    <!-- Card 4: Total Frekuensi Mutasi -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-[9px] font-black uppercase tracking-wider text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200">
                                FREKUENSI MUTASI
                            </span>
                            <h3 class="text-lg font-black text-slate-900 mt-1.5">
                                {{ number_format($totalCount, 0, ',', '.') }} <span class="text-xs font-bold text-slate-400">transaksi</span>
                            </h3>
                            <p class="text-[10px] text-slate-500 mt-0.5">Rentang: {{ $daysLabel }}</p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-black text-base border border-amber-100 shadow-inner">
                            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        </div>
                    </div>

                </div>
            </div>

            <!-- KARTU RINGKAS DANA ASURANSI & TALANGAN BARANG -->
            <div class="p-4 rounded-2xl border {{ $insurancePool['is_deficit'] ? 'bg-rose-50/70 border-rose-200' : 'bg-emerald-50/60 border-emerald-200' }} shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b {{ $insurancePool['is_deficit'] ? 'border-rose-100' : 'border-emerald-100' }}">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl {{ $insurancePool['is_deficit'] ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center font-bold text-sm shrink-0">
                            🛡️
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900">Pool Dana Asuransi Barang</h3>
                                @if($insurancePool['is_deficit'])
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-rose-600 text-white animate-pulse">DEFISIT / PLATFORM NOMBOKI</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-600 text-white">SURPLUS KAS</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">Kas khusus pool premi perlindungan pesanan dan talangan ganti rugi barang.</p>
                        </div>
                    </div>

                    <a href="{{ route('admin.settings.tariffs') }}#asuransi" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 shrink-0 shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <span>Atur Premi & Trigger</span>
                    </a>
                </div>

                <!-- 4 Metrik Kas Asuransi -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-3 text-xs">
                    <div class="p-2.5 rounded-xl bg-white/80 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Total Premi Masuk</span>
                        <span class="text-sm font-black text-emerald-700 block mt-0.5 font-mono">
                            Rp {{ number_format($insurancePool['total_premi_all_time'], 0, ',', '.') }}
                        </span>
                        <span class="text-[9px] text-slate-400 block mt-0.5">Akumulasi premi dari order</span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-white/80 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Klaim Ganti Rugi Keluar</span>
                        <span class="text-sm font-black text-rose-600 block mt-0.5 font-mono">
                            Rp {{ number_format($insurancePool['total_klaim_all_time'], 0, ',', '.') }}
                        </span>
                        <span class="text-[9px] text-slate-400 block mt-0.5">Ditalangi ke customer</span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-white/80 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Saldo Bersih Pool Kas</span>
                        <span class="text-sm font-black {{ $insurancePool['is_deficit'] ? 'text-rose-600' : 'text-emerald-700' }} block mt-0.5 font-mono">
                            {{ $insurancePool['net_pool_all_time'] >= 0 ? '+' : '' }}Rp {{ number_format($insurancePool['net_pool_all_time'], 0, ',', '.') }}
                        </span>
                        <span class="text-[9px] text-slate-400 block mt-0.5">Posisi likuiditas kas asuransi</span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-white/80 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Piutang Jastiper Minus</span>
                        <span class="text-sm font-black text-amber-800 block mt-0.5 font-mono">
                            Rp {{ number_format($insurancePool['total_jastiper_debt'], 0, ',', '.') }}
                        </span>
                        <span class="text-[9px] text-slate-400 block mt-0.5">Talangan yang akan dipotongkan</span>
                    </div>
                </div>
            </div>

            <!-- KARTU RINGKAS PENDAPATAN & LABA PLATFORM (KOMISI ONGKIR + MARGIN MARKUP TOKO) -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center font-bold text-sm shrink-0">
                            🏷️
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-xs sm:text-sm font-bold text-slate-900">Laba Bersih & Margin Platform (Periode: {{ $daysLabel }})</h2>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Total Laba: Rp {{ number_format($totalLabaPlatform, 0, ',', '.') }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">Pemasukan platform dari potongan komisi jastiper dan selisih markup harga modal (HPP) barang merchant.</p>
                        </div>
                    </div>

                    <a href="{{ route('admin.settings.tariffs') }}" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold transition flex items-center gap-1.5 shrink-0 cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <span>Pengaturan Tarif</span>
                    </a>
                </div>

                <!-- 3 Metrik Laba Platform -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 text-xs">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Komisi Ongkir Jastiper</span>
                        <span class="text-sm font-black text-emerald-600 block mt-0.5 font-mono">
                            Rp {{ number_format($totalCommissionOngkir, 0, ',', '.') }}
                        </span>
                        <span class="text-[10px] text-slate-400 block mt-0.5">Potongan dari ongkos kirim pesanan</span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">Laba Markup Barang Toko</span>
                        <span class="text-sm font-black text-emerald-600 block mt-0.5 font-mono">
                            Rp {{ number_format($totalMarkupProfit, 0, ',', '.') }}
                        </span>
                        <span class="text-[10px] text-slate-400 block mt-0.5">Margin otomatis dari produk toko merchant</span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
                        <span class="text-[10px] font-bold text-emerald-700 block uppercase">Total Laba Bersih Platform</span>
                        <span class="text-sm font-black text-emerald-700 block mt-0.5 font-mono">
                            Rp {{ number_format($totalLabaPlatform, 0, ',', '.') }}
                        </span>
                        <span class="text-[10px] text-emerald-600/80 block mt-0.5">Komisi jastiper + laba markup toko</span>
                    </div>
                </div>
            </div>

            <!-- DAFTAR PENYESUAIAN & SELISIH NOTA AKHIR TOKO NON-MITRA -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 bg-slate-50/70">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Daftar Penyesuaian &amp; Selisih Nota Akhir Toko Non-Mitra</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Monitoring transaksi dengan selisih nota akhir (penambahan cash di lokasi vs pengembalian otomatis ke dompet customer).</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-bold">
                            Penambahan Cash ({{ $settlementSummary['cash_addition_count'] ?? 0 }}): Rp {{ number_format((float) ($settlementSummary['cash_addition_total'] ?? 0), 0, ',', '.') }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">
                            Dikembalikan ke Dompet ({{ $settlementSummary['refund_count'] ?? 0 }}): Rp {{ number_format((float) ($settlementSummary['refund_total'] ?? 0), 0, ',', '.') }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-700 font-bold">
                            Menunggu ACC: {{ $settlementSummary['pending_acc_count'] ?? 0 }}
                        </span>
                    </div>
                </div>

                <div class="px-4 sm:px-5 py-2.5 border-b border-slate-100 flex flex-wrap items-center gap-2 bg-white">
                    <span class="text-[11px] font-bold text-slate-500">Filter Selisih Nota:</span>
                    @foreach([
                        'all' => 'Semua Nota',
                        'cash_addition' => 'Penambahan Cash',
                        'refund' => 'Dikembalikan ke Dompet',
                        'exact' => 'Sesuai Estimasi',
                    ] as $filterKey => $filterLabel)
                        <a href="{{ request()->fullUrlWithQuery(['settlement_type' => $filterKey]) }}"
                           class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition {{ ($settlementTypeFilter ?? 'all') === $filterKey ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                            {{ $filterLabel }}
                        </a>
                    @endforeach
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3 px-4">Order</th>
                                <th class="py-3 px-4">Customer / Jastiper</th>
                                <th class="py-3 px-4 text-right">Estimasi Awal</th>
                                <th class="py-3 px-4 text-right">Nota Akhir</th>
                                <th class="py-3 px-4">Keterangan Selisih</th>
                                <th class="py-3 px-4">Status ACC</th>
                                <th class="py-3 px-4">Bukti Foto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($settlementOrders ?? [] as $sOrder)
                                @php
                                    $diffAbs = abs((float) ($sOrder->price_difference ?? 0));
                                    $acc = $sOrder->customer_settlement_status;
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="font-extrabold text-slate-900">#{{ $sOrder->id }}</span>
                                        <span class="text-[10px] text-slate-500 block">{{ $sOrder->delivery_time ? $sOrder->delivery_time->format('d M H:i') : ($sOrder->created_at?->format('d M H:i')) }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-800">{{ $sOrder->customer?->name ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-500">Jastiper: {{ $sOrder->jastiper?->name ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-right font-semibold text-slate-700 whitespace-nowrap">
                                        Rp {{ number_format((float) $sOrder->prepaid_items_total, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-extrabold text-slate-900 whitespace-nowrap">
                                        Rp {{ number_format((float) $sOrder->actual_items_total, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if($sOrder->settlement_type === 'cash_addition')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 font-bold text-[11px]">
                                                Penambahan Cash +Rp {{ number_format($diffAbs, 0, ',', '.') }}
                                            </span>
                                        @elseif($sOrder->settlement_type === 'refund')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 font-bold text-[11px]">
                                                Dikembalikan ke Dompet Rp {{ number_format($diffAbs, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[11px]">
                                                Sesuai Estimasi (Rp 0)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $acc === 'approved' || $acc === 'auto_approved' ? 'bg-emerald-100 text-emerald-700' : ($acc === 'disputed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                                            {{ $acc === 'approved' ? 'ACC Customer' : ($acc === 'auto_approved' ? 'Auto-ACC' : ($acc === 'disputed' ? 'Disputed' : 'Pending ACC')) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5">
                                            @if($sOrder->delivery_photo)
                                                <a href="{{ Storage::url($sOrder->delivery_photo) }}" target="_blank" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold">Foto Pesanan</a>
                                            @endif
                                            @if($sOrder->receipt_photo)
                                                <a href="{{ Storage::url($sOrder->receipt_photo) }}" target="_blank" class="px-2 py-1 rounded bg-amber-100 hover:bg-amber-200 text-amber-800 text-[10px] font-bold">Foto Nota</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-xs text-slate-400">Belum ada data penyesuaian nota akhir toko non-mitra pada filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TABEL MASTER DATA MUTASI -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                            <span>Daftar Mutasi Keuangan</span>
                            <span class="text-xs px-2.5 py-0.5 rounded-full bg-slate-200/80 text-slate-700 font-bold">
                                {{ $mutations->total() }} Data
                            </span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Semua entri debit dan kredit tercatat secara runtut berdasarkan waktu.</p>
                    </div>

                    <!-- Per Page Selector -->
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-500 font-bold">Baris per halaman:</span>
                        <form action="{{ route('admin.mutations.index') }}" method="GET" class="inline">
                            <input type="hidden" name="days" value="{{ $days }}">
                            <input type="hidden" name="type" value="{{ $type }}">
                            <input type="hidden" name="role" value="{{ $role }}">
                            <input type="hidden" name="source" value="{{ $source }}">
                            <input type="hidden" name="search" value="{{ $search }}">
                            <select name="per_page" onchange="this.form.submit()" class="text-xs font-bold border border-slate-200 rounded-lg px-2.5 py-1 bg-white focus:outline-none">
                                @foreach([10, 15, 25, 50, 100] as $pp)
                                    <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>

                <!-- Table Body -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200 sticky top-0 z-10 shadow-2xs">
                            <tr>
                                <th class="py-3 px-4 bg-slate-50">No / ID & Waktu</th>
                                <th class="py-3 px-4 bg-slate-50">Pemilik Akun & Kontak</th>
                                <th class="py-3 px-4 bg-slate-50">Arus Mutasi</th>
                                <th class="py-3 px-4 bg-slate-50">Kategori / Sumber</th>
                                <th class="py-3 px-4 bg-slate-50 text-right">Nominal (Rp)</th>
                                <th class="py-3 px-4 bg-slate-50">Keterangan / Deskripsi</th>
                                <th class="py-3 px-4 bg-slate-50 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700 bg-white">
                            @forelse($mutations as $mut)
                            @php
                                $owner = $mut->wallet?->owner;
                                $ownerRole = $mut->wallet?->owner_role ?? 'unknown';
                                $isKredit = $mut->type === 'kredit';
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                
                                <!-- ID & Waktu -->
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded text-[11px]">
                                            #MUT-{{ str_pad($mut->id, 5, '0', STR_PAD_LEFT) }}
                                        </span>
                                    </div>
                                    <span class="text-slate-600 block mt-1 font-semibold text-[11px]">
                                        {{ $mut->created_at->format('d M Y, H:i') }} WIB
                                    </span>
                                    <span class="text-[10px] text-slate-400 block">
                                        {{ $mut->created_at->diffForHumans() }}
                                    </span>
                                </td>

                                <!-- Pemilik Akun & Kontak -->
                                <td class="py-4 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-black text-xs shrink-0 {{ $ownerRole === 'customer' ? 'bg-sky-100 text-sky-700' : 'bg-emerald-100 text-emerald-700' }}">
                                            {{ strtoupper(substr($owner->name ?? 'U', 0, 2)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <h4 class="font-bold text-slate-900 truncate max-w-[150px]">
                                                    {{ $owner->name ?? 'Pengguna #' . ($mut->wallet?->owner_id ?? '-') }}
                                                </h4>
                                                @if($ownerRole === 'customer')
                                                    <span class="text-[9px] font-black px-1.5 py-0.2 rounded bg-sky-50 text-sky-700 border border-sky-200">
                                                        Customer
                                                    </span>
                                                @elseif($ownerRole === 'jastiper')
                                                    <span class="text-[9px] font-black px-1.5 py-0.2 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        Jastiper
                                                    </span>
                                                @else
                                                    <span class="text-[9px] font-black px-1.5 py-0.2 rounded bg-slate-100 text-slate-600">
                                                        {{ ucfirst($ownerRole) }}
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-slate-500 font-mono block">
                                                {{ $owner->phone_number ?? '-' }}
                                            </span>
                                            <span class="text-[10px] text-slate-400 block mt-0.5">
                                                Saldo Dompet: <strong>Rp {{ number_format($mut->wallet?->balance ?? 0, 0, ',', '.') }}</strong>
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Arus Mutasi (Kredit/Debit) -->
                                <td class="py-4 px-4 whitespace-nowrap">
                                    @if($isKredit)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
                                            + KREDIT (Masuk)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200">
                                            <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"></path></svg>
                                            - DEBIT (Keluar)
                                        </span>
                                    @endif
                                </td>

                                <!-- Kategori & Referensi -->
                                <td class="py-4 px-4 whitespace-nowrap">
                                    @php
                                        $sourceBadgeColors = [
                                            'topup' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                            'order_completion' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'item_reimbursement' => 'bg-teal-50 text-teal-700 border-teal-200',
                                            'pembayaran_order' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'withdraw' => 'bg-purple-50 text-purple-700 border-purple-200',
                                            'refund' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'komisi' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        ];
                                        $badgeColor = $sourceBadgeColors[$mut->source] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                                        $sourceName = $availableSources[$mut->source] ?? ucfirst(str_replace('_', ' ', $mut->source));
                                    @endphp
                                    <span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded-lg border {{ $badgeColor }}">
                                        {{ $sourceName }}
                                    </span>
                                    @if($mut->reference_order_id)
                                        <span class="block mt-1 text-[10px] font-mono font-bold text-slate-500">
                                            Ref: Order #{{ $mut->reference_order_id }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Nominal (Rp) -->
                                <td class="py-4 px-4 text-right whitespace-nowrap font-mono">
                                    <span class="text-sm font-black {{ $isKredit ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $isKredit ? '+' : '-' }}Rp {{ number_format($mut->amount, 0, ',', '.') }}
                                    </span>
                                </td>

                                <!-- Keterangan / Deskripsi -->
                                <td class="py-4 px-4 max-w-xs">
                                    <p class="text-xs text-slate-700 leading-snug line-clamp-2" title="{{ $mut->description }}">
                                        {{ $mut->description ?: 'Mutasi transaksi sistem.' }}
                                    </p>
                                </td>

                                <!-- Aksi / Detail Modal -->
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    <button type="button" 
                                        onclick="showMutationDetail({{ json_encode([
                                            'id' => '#MUT-' . str_pad($mut->id, 5, '0', STR_PAD_LEFT),
                                            'waktu' => $mut->created_at->format('d M Y, H:i:s') . ' WIB (' . $mut->created_at->diffForHumans() . ')',
                                            'pemilik' => ($owner->name ?? 'User #' . ($mut->wallet?->owner_id ?? '-')),
                                            'role' => ucfirst($ownerRole),
                                            'phone' => ($owner->phone_number ?? '-'),
                                            'tipe' => $isKredit ? 'KREDIT (Uang Masuk)' : 'DEBIT (Uang Keluar)',
                                            'sumber' => $sourceName,
                                            'nominal' => ($isKredit ? '+' : '-') . 'Rp ' . number_format($mut->amount, 0, ',', '.'),
                                            'saldo_terkini' => 'Rp ' . number_format($mut->wallet?->balance ?? 0, 0, ',', '.'),
                                            'order_ref' => $mut->reference_order_id ? ('Order #' . $mut->reference_order_id) : '-',
                                            'deskripsi' => $mut->description ?: '-',
                                        ]) }})"
                                        class="px-2.5 py-1 text-[11px] font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        Detail
                                    </button>
                                </td>

                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                    </div>
                                    <h4 class="font-bold text-slate-700 text-sm">Tidak Ada Mutasi Ditemukan</h4>
                                    <p class="text-xs text-slate-400 mt-1">Tidak ada data transaksi yang cocok dengan filter "{{ $daysLabel }}". Coba pilih rentang hari yang lebih panjang.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination (Docked at bottom of table card) -->
                @if($mutations->hasPages())
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50 shrink-0">
                    {{ $mutations->links() }}
                </div>
                @endif
            </div>

        </main>
        
    </div>

</div>

<!-- MODAL DETAIL MUTASI -->
<div id="mutation-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 transform transition-all animate-fade-in">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-800 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                </div>
                <div>
                    <h3 class="font-black text-sm text-slate-900">Rincian Lengkap Mutasi</h3>
                    <span id="modal-id" class="text-xs font-mono font-bold text-slate-500 block"></span>
                </div>
            </div>
            <button onclick="closeMutationDetail()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition">
                &times;
            </button>
        </div>

        <div class="py-4 space-y-3 text-xs">
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-bold">Waktu Transaksi</span>
                <span id="modal-waktu" class="text-slate-800 font-semibold text-right"></span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-bold">Nama Pemilik Akun</span>
                <span id="modal-pemilik" class="text-slate-800 font-bold"></span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-bold">Peran (Role) & Kontak</span>
                <span id="modal-role-contact" class="text-slate-800 font-semibold text-right"></span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-bold">Arus Mutasi</span>
                <span id="modal-tipe" class="font-black"></span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-bold">Kategori Sumber</span>
                <span id="modal-sumber" class="text-slate-800 font-bold"></span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-bold">Referensi Order</span>
                <span id="modal-order-ref" class="text-slate-800 font-mono font-bold"></span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-bold">Nominal Transaksi</span>
                <span id="modal-nominal" class="text-sm font-black font-mono"></span>
            </div>
            <div class="flex justify-between py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-bold">Saldo Terkini Akun</span>
                <span id="modal-saldo" class="text-slate-800 font-bold font-mono"></span>
            </div>
            <div class="pt-2">
                <span class="text-slate-500 font-bold block mb-1">Catatan / Deskripsi Sistem:</span>
                <div id="modal-deskripsi" class="p-3 bg-slate-50 rounded-xl text-slate-700 leading-relaxed border border-slate-200"></div>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button onclick="closeMutationDetail()" class="px-5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function showMutationDetail(data) {
        document.getElementById('modal-id').innerText = data.id;
        document.getElementById('modal-waktu').innerText = data.waktu;
        document.getElementById('modal-pemilik').innerText = data.pemilik;
        document.getElementById('modal-role-contact').innerText = data.role + ' • ' + data.phone;
        document.getElementById('modal-tipe').innerText = data.tipe;
        document.getElementById('modal-tipe').className = data.tipe.includes('KREDIT') ? 'text-emerald-600 font-black' : 'text-rose-600 font-black';
        document.getElementById('modal-sumber').innerText = data.sumber;
        document.getElementById('modal-order-ref').innerText = data.order_ref;
        document.getElementById('modal-nominal').innerText = data.nominal;
        document.getElementById('modal-nominal').className = data.nominal.startsWith('+') ? 'text-emerald-600 font-black text-sm' : 'text-rose-600 font-black text-sm';
        document.getElementById('modal-saldo').innerText = data.saldo_terkini;
        document.getElementById('modal-deskripsi').innerText = data.deskripsi;
        
        document.getElementById('mutation-modal').classList.remove('hidden');
    }

    function closeMutationDetail() {
        document.getElementById('mutation-modal').classList.add('hidden');
    }
</script>
@endsection
