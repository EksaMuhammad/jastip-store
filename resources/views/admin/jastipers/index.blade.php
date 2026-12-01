@extends('layouts.support')

@section('title', 'Panel Admin - Daftar Jastiper')

@section('content')
<div class="flex min-h-screen bg-[#F3F4F6]">
    
    <!-- UNIFIED LEFT SIDEBAR -->
    @include('layouts.admin-sidebar')

    <!-- RIGHT CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0">
        
        <!-- Top Nav Bar -->
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6 lg:px-8 shrink-0 z-40">
            <div class="flex items-center gap-4">
                <button class="lg:hidden text-slate-600 hover:text-slate-900 transition" onclick="toggleMobileSidebar()">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold text-slate-700 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-full uppercase tracking-wider font-mono">Jastiper & Driver Directory</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-slate-900 rounded-full flex items-center justify-center font-bold text-white text-xs">
                    AD
                </div>
                <span class="text-xs font-bold text-slate-700 hidden sm:inline">Admin JastipKuy</span>
            </div>
        </header>

        <!-- Main Body -->
        <main class="flex-1 p-4 lg:p-6 space-y-4">
            
            @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-start gap-3 text-emerald-800">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <p class="text-xs font-bold">{{ session('success') }}</p>
                    @if(session('import_errors') && count(session('import_errors')) > 0)
                        <ul class="mt-2 text-[11px] text-emerald-700 list-disc list-inside space-y-0.5">
                            @foreach(session('import_errors') as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            @endif

            @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 flex items-center gap-3 text-rose-700 text-xs font-semibold">
                <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>{{ session('error') }}</span>
            </div>
            @endif

            @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- FROZEN TOP SECTION: Header & Search Toolbar -->
            <div class="shrink-0 space-y-3">
                <!-- Header & Metrics -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl lg:text-2xl font-black text-slate-800 tracking-tight">Daftar Mitra Jastiper</h1>
                        <p class="text-xs text-slate-500 mt-0.5">Data lengkap seluruh mitra driver & jastiper, status kerja, wilayah, dan performa pesanan</p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button type="button" onclick="document.getElementById('modal-import-jastiper').classList.remove('hidden')" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-2xs flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-emerald-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            <span>Import CSV</span>
                        </button>
                        <a href="{{ route('admin.jastipers.print', request()->query()) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition shadow-2xs flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                            <span>Cetak PDF</span>
                        </a>
                    </div>
                </div>

                <!-- Metrics Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <!-- Total Saldo Keseluruhan Jastiper (Belum Withdraw) -->
                    <div class="bg-gradient-to-br from-emerald-500/10 via-white to-white border border-emerald-200/80 rounded-2xl p-4 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-emerald-700 text-[10px] uppercase font-black tracking-wider block">Total Saldo Belum Withdraw</span>
                            <span class="text-xl font-black text-emerald-600 font-mono mt-0.5 block">
                                Rp {{ number_format($totalJastiperBalance, 0, ',', '.') }}
                            </span>
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Dana mengendap dompet jastiper</span>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                            💰
                        </div>
                    </div>

                    <!-- Total Mitra Terdaftar -->
                    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-slate-400 text-[10px] uppercase font-bold tracking-wider block">Mitra Terdaftar</span>
                            <span class="text-xl font-black text-slate-800 font-mono mt-0.5 block">
                                {{ number_format($totalJastiperCount, 0, ',', '.') }}
                            </span>
                            <span class="text-[10px] text-slate-400 mt-0.5 block">{{ $totalApprovedCount }} akun terverifikasi</span>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                            🛵
                        </div>
                    </div>

                    <!-- Sedang Online -->
                    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-emerald-600 text-[10px] uppercase font-bold tracking-wider block">Sedang Online</span>
                            <span class="text-xl font-black text-emerald-600 font-mono mt-0.5 block">
                                {{ number_format($totalOnlineCount, 0, ',', '.') }}
                            </span>
                            <span class="text-[10px] text-emerald-600/70 mt-0.5 block">Tersedia & siap terima order</span>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                            🟢
                        </div>
                    </div>

                    <!-- Sedang Offline -->
                    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs flex items-center justify-between">
                        <div>
                            <span class="text-slate-400 text-[10px] uppercase font-bold tracking-wider block">Sedang Offline</span>
                            <span class="text-xl font-black text-slate-500 font-mono mt-0.5 block">
                                {{ number_format(max(0, $totalJastiperCount - $totalOnlineCount), 0, ',', '.') }}
                            </span>
                            <span class="text-[10px] text-slate-400 mt-0.5 block">Belum login / tidak aktif</span>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center text-xl shrink-0">
                            ⚪
                        </div>
                    </div>
                </div>

                <!-- Filter & Search Toolbar (Frozen) -->
                <div class="bg-white border border-slate-200 rounded-2xl p-3 lg:p-3.5 shadow-xs">
                    <form action="{{ route('admin.jastipers.index') }}" method="GET" class="flex flex-wrap items-center justify-between gap-2.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <!-- Search Box -->
                            <div class="relative">
                                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, HP, lokasi check-in..."
                                    class="text-xs bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-4 py-2 text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400 w-64">
                                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>

                            <!-- Work Status Filter -->
                            <select name="work_status" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400">
                                <option value="all" {{ $workStatus === 'all' ? 'selected' : '' }}>Semua Status Kerja</option>
                                <option value="tersedia" {{ $workStatus === 'tersedia' ? 'selected' : '' }}>Tersedia (Menerima Order)</option>
                                <option value="standby" {{ $workStatus === 'standby' ? 'selected' : '' }}>Standby / Rehat</option>
                                <option value="offline" {{ $workStatus === 'offline' ? 'selected' : '' }}>Offline</option>
                            </select>

                            <!-- Verification Status Filter -->
                            <select name="verification_status" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400">
                                <option value="all" {{ $verificationStatus === 'all' ? 'selected' : '' }}>Semua Status Akun</option>
                                <option value="approved" {{ $verificationStatus === 'approved' ? 'selected' : '' }}>Terverifikasi (Approved)</option>
                                <option value="pending" {{ $verificationStatus === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                                <option value="rejected" {{ $verificationStatus === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                            </select>

                            <!-- Wilayah Filter -->
                            <select name="wilayah_id" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900/10 focus:border-slate-400">
                                <option value="all" {{ $wilayahId === 'all' ? 'selected' : '' }}>Semua Wilayah</option>
                                @foreach($wilayahList as $wil)
                                <option value="{{ $wil->id }}" {{ (string)$wilayahId === (string)$wil->id ? 'selected' : '' }}>{{ $wil->name }}</option>
                                @endforeach
                            </select>

                            <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold px-4 py-2 rounded-xl transition">
                                Cari
                            </button>

                            @if(!empty($search) || $workStatus !== 'all' || $verificationStatus !== 'all' || $wilayahId !== 'all')
                            <a href="{{ route('admin.jastipers.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900 underline px-2">
                                Reset Filter
                            </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- Jastiper Table (Scrollable Area) -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200 sticky top-0 z-10 shadow-2xs">
                            <tr>
                                <th class="px-5 py-3.5 bg-slate-50">ID Jastiper</th>
                                <th class="px-5 py-3.5 bg-slate-50">Nama & Kontak</th>
                                <th class="px-5 py-3.5 bg-slate-50">Status Kerja</th>
                                <th class="px-5 py-3.5 bg-slate-50">Verifikasi KTP</th>
                                <th class="px-5 py-3.5 bg-slate-50">Lokasi Check-in</th>
                                <th class="px-5 py-3.5 bg-slate-50">Saldo Dompet</th>
                                <th class="px-5 py-3.5 bg-slate-50">Pesanan (Aktif / Selesai)</th>
                                <th class="px-5 py-3.5 bg-slate-50">Rating</th>
                                <th class="px-5 py-3.5 bg-slate-50">Wilayah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($jastipers as $jastiper)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="font-mono font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded">
                                        #JAS-{{ str_pad($jastiper->id, 4, '0', STR_PAD_LEFT) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-slate-900 text-white font-black flex items-center justify-center text-xs">
                                            {{ strtoupper(substr($jastiper->name ?? 'J', 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-800 text-xs flex items-center gap-1.5">
                                                {{ $jastiper->name ?? 'Tanpa Nama' }}
                                                @if($jastiper->badge)
                                                <span class="text-[9px] bg-amber-50 text-amber-700 px-1.5 py-0.2 rounded border border-amber-200 font-bold">
                                                    {{ $jastiper->badge->title ?? 'Badge' }}
                                                </span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] font-mono text-slate-400">{{ $jastiper->phone_number }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if($jastiper->work_status === 'tersedia')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Tersedia
                                        </span>
                                    @elseif($jastiper->work_status === 'standby')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                            Standby
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                            Offline
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if($jastiper->verification_status === 'approved')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Approved
                                        </span>
                                    @elseif(in_array($jastiper->verification_status, ['pending', 'menunggu', 'belum']))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Menunggu Verifikasi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if($jastiper->checkin_location)
                                        <div class="flex items-center gap-1 text-slate-700 font-semibold text-xs">
                                            <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                                            <span class="truncate max-w-[170px]">{{ $jastiper->checkin_location }}</span>
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-[10px] italic">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @php
                                        $balance = $jastiper->wallet ? $jastiper->wallet->balance : 0;
                                    @endphp
                                    <span class="font-black text-xs {{ $balance > 0 ? 'text-indigo-600' : 'text-slate-500' }}">
                                        Rp {{ number_format($balance, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        @if($jastiper->active_orders_count > 0)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            {{ $jastiper->active_orders_count }} Aktif
                                        </span>
                                        @endif
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                            {{ $jastiper->completed_orders_count }} Selesai
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1">
                                        <span class="text-amber-500">★</span>
                                        <span class="font-bold text-slate-800 text-xs">
                                            {{ $jastiper->ratings_avg_rating ? number_format($jastiper->ratings_avg_rating, 1) : '-' }}
                                        </span>
                                        <span class="text-[10px] text-slate-400">({{ $jastiper->ratings_count }})</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-slate-600 font-medium">
                                    {{ $jastiper->wilayah->name ?? 'Semua Wilayah' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="px-5 py-12 text-center text-slate-400">
                                    <svg class="w-8 h-8 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                    Tidak ada data jastiper yang cocok dengan kriteria pencarian.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($jastipers->hasPages())
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50 shrink-0">
                    {{ $jastipers->links() }}
                </div>
                @endif
            </div>

        </main>
    </div>

</div>

<!-- Mobile Sidebar Overlay -->
<div id="mobile-sidebar" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex">
    <div class="w-72 bg-slate-950 h-full flex flex-col justify-between p-4 shadow-xl text-slate-350">
        <div>
            <div class="h-16 flex items-center px-4 gap-3">
                <div class="w-8 h-8 bg-rose-600 rounded-lg flex items-center justify-center font-bold text-white text-sm">
                    JK
                </div>
                <div>
                    <h3 class="font-extrabold text-sm text-white tracking-wide">JastipKuy</h3>
                    <span class="text-[8px] font-black text-rose-500 tracking-widest uppercase block -mt-0.5">ADMIN PORTAL</span>
                </div>
            </div>

            <nav class="mt-6 space-y-1.5">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-slate-400 hover:text-white font-bold text-xs">
                    <span>Dashboard Utama</span>
                </a>
                <a href="{{ route('admin.verification') }}" class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-slate-400 hover:text-white font-bold text-xs">
                    <span>Verifikasi Jastiper</span>
                </a>
                <a href="{{ route('admin.payments') }}" class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-slate-400 hover:text-white font-bold text-xs">
                    <span>Verifikasi Pembayaran</span>
                </a>
                <a href="{{ route('admin.merchants.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-slate-400 hover:text-white font-bold text-xs">
                    <span>Kelola Merchant</span>
                </a>
                <a href="{{ route('admin.promos.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-slate-400 hover:text-white font-bold text-xs">
                    <span>Manajemen Promo</span>
                </a>
                <a href="{{ route('admin.customers.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-slate-400 hover:text-white font-bold text-xs">
                    <span>Daftar Pelanggan</span>
                </a>
                <a href="{{ route('admin.jastipers.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-2xl bg-rose-600/10 text-rose-500 font-bold text-xs">
                    <span>Daftar Jastiper</span>
                </a>
                <a href="{{ route('admin.withdraws') }}" class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-slate-400 hover:text-white font-bold text-xs">
                    <span>Withdraw Jastiper</span>
                </a>
            </nav>
        </div>

        <div class="p-4 border-t border-slate-900">
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-2xl text-rose-500 font-bold text-xs">
                    <span>Keluar Panel</span>
                </button>
            </form>
        </div>
    </div>
    <div class="flex-grow h-full" onclick="toggleMobileSidebar()"></div>
</div>

<!-- Modal Import CSV Jastiper -->
<div id="modal-import-jastiper" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="document.getElementById('modal-import-jastiper').classList.add('hidden')"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-100">
            <form action="{{ route('admin.jastipers.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="p-6 sm:p-8 space-y-6">
                    <!-- Header Modal -->
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-lg">
                                🛵
                            </div>
                            <div>
                                <h3 class="font-display font-black text-lg text-slate-800">Import Mitra Jastiper Massal</h3>
                                <p class="text-xs text-slate-400">Unggah file CSV untuk membuat akun login driver & jastiper</p>
                            </div>
                        </div>
                        <button type="button" onclick="document.getElementById('modal-import-jastiper').classList.add('hidden')" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center transition">
                            ✕
                        </button>
                    </div>

                    <!-- Template Info & Download -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Format File CSV</span>
                            <a href="{{ route('admin.jastipers.import.template') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                <span>Unduh Format CSV Contoh</span>
                            </a>
                        </div>
                        <ul class="text-[11px] text-slate-500 space-y-1 list-disc list-inside">
                            <li>Kolom wajib: <b>nama</b>, <b>no_hp</b>, <b>wilayah</b> (nama/ID kota)</li>
                            <li>Kolom opsional: <b>radius_km</b> (default: <code>10</code>), <b>password</b> (default: <code>123456</code>), <b>saldo_awal</b> (misal: <code>100000</code>)</li>
                            <li><b class="text-amber-700">Ketentuan Verifikasi:</b> Akun login langsung dibuatkan dan mitra dapat login langsung. Namun status verifikasi awal disetel <b>Menunggu Verifikasi</b> (tetap butuh verifikasi berkas agar aktif menerima pesanan).</li>
                            <li>Nomor HP yang sudah ada akan otomatis dilewati agar data aman.</li>
                        </ul>
                    </div>

                    <!-- File Input -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Pilih File CSV (.csv)</label>
                        <input type="file" name="csv_file" accept=".csv, text/csv, text/plain" required
                            class="w-full text-xs text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 file:cursor-pointer border border-slate-200 rounded-2xl p-2 bg-slate-50 focus:outline-none">
                        <p class="text-[10px] text-slate-400">Maksimal ukuran file: 5MB</p>
                    </div>
                </div>

                <!-- Footer Modal -->
                <div class="bg-slate-50 px-6 py-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('modal-import-jastiper').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-white font-bold text-xs transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-600/20 transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Mulai Impor Jastiper</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleMobileSidebar() {
        const sidebar = document.getElementById('mobile-sidebar');
        if (sidebar.classList.contains('hidden')) {
            sidebar.classList.remove('hidden');
        } else {
            sidebar.classList.add('hidden');
        }
    }
</script>
@endsection
