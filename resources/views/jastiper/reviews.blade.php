@extends('layouts.support')

@section('title', 'Penilaian & Ulasan Jastiper')

@section('content')
<div class="min-h-screen bg-[#F8FAFC]">

    {{-- ===== HEADER ===== --}}
    <div class="relative bg-rose-600 pt-5 pb-20 overflow-hidden">
        <div class="absolute -top-10 -right-10 w-48 h-48 bg-white/10 rounded-full"></div>
        <div class="absolute top-10 -right-4 w-28 h-28 bg-white/10 rounded-full"></div>
        <div class="absolute -bottom-6 left-1/3 w-24 h-24 bg-white/10 rounded-full"></div>

        <div class="relative z-10 max-w-lg mx-auto px-4 flex items-center gap-3">
            <a href="{{ route('jastiper.profile') }}" class="text-white/80 hover:text-white transition" title="Kembali ke Profil">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path>
                </svg>
            </a>
            <div>
                <h1 class="font-display font-black text-xl text-white tracking-tight">Penilaian & Ulasan</h1>
                <p class="text-[11px] text-white/80 font-medium">Riwayat rating dan ulasan dari customer</p>
            </div>
        </div>
    </div>

    {{-- ===== MAIN CONTAINER ===== --}}
    <div class="max-w-lg mx-auto px-4 -mt-14 pb-28 space-y-4 relative z-10">

        {{-- ===== RINGKASAN RATING ===== --}}
        <div class="bg-white rounded-2xl shadow-[0_8px_30px_-4px_rgba(0,0,0,0.08)] border border-slate-100 p-4">
            <div class="grid grid-cols-2 gap-2 text-center divide-x divide-slate-100">
                <div class="px-2">
                    <span class="text-[10px] font-bold text-slate-400 block uppercase">Rating Rata-rata</span>
                    <div class="flex items-center justify-center gap-1 mt-1">
                        <svg class="w-4 h-4 text-amber-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        <span class="text-lg font-black text-slate-900 font-display">{{ $ratingAvg ? number_format($ratingAvg, 1) : '—' }}</span>
                        @if($ratingAvg)
                            <span class="text-[10px] font-semibold text-slate-400">/ 5.0</span>
                        @endif
                    </div>
                </div>
                <div class="px-2">
                    <span class="text-[10px] font-bold text-slate-400 block uppercase">Total Ulasan</span>
                    <span class="text-lg font-black text-slate-900 font-display mt-1 block">{{ $totalReviews }}</span>
                </div>
            </div>
        </div>

        {{-- ===== DAFTAR ULASAN ===== --}}
        @if($ratings->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-100 p-8 text-center shadow-xs">
                <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3 text-slate-400">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                </div>
                <h4 class="font-bold text-slate-800 text-sm">Belum Ada Ulasan</h4>
                <p class="text-xs text-slate-400 mt-1 max-w-[240px] mx-auto leading-normal">
                    Penilaian dan ulasan dari customer setelah pesanan selesai akan muncul di sini.
                </p>
                <a href="{{ route('jastiper.profile') }}" class="inline-block mt-4 px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold rounded-xl shadow-xs transition">
                    Kembali ke Profil
                </a>
            </div>
        @else
            <div class="space-y-3">
                @foreach($ratings as $item)
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-2.5">
                        {{-- Baris Atas: Customer & Bintang --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-600 font-bold text-xs shrink-0">
                                    {{ strtoupper(substr($item->customer->name ?? 'C', 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-xs text-slate-900 truncate">{{ $item->customer->name ?? 'Customer' }}</h4>
                                    <span class="text-[10px] text-slate-400 font-medium block">{{ $item->created_at->format('d M Y, H:i') }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-0.5 shrink-0 pt-0.5">
                                @for($i = 1; $i <= 5; $i++)
                                    <svg class="w-3.5 h-3.5 {{ $i <= $item->rating ? 'text-amber-400' : 'text-slate-200' }}" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                @endfor
                                <span class="text-[11px] font-black text-slate-700 ml-1">{{ $item->rating }}.0</span>
                            </div>
                        </div>

                        {{-- Isi Ulasan --}}
                        @if(filled($item->review_text))
                            <p class="text-xs text-slate-700 leading-relaxed">{{ $item->review_text }}</p>
                        @else
                            <p class="text-[11px] text-slate-400 italic">Customer tidak menambahkan komentar tertulis.</p>
                        @endif

                        {{-- Info Singkat Pesanan --}}
                        @if($item->order)
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2 text-[10px] text-slate-400 font-medium">
                                <span class="font-mono font-bold text-slate-500">#Order {{ $item->order->id }}</span>
                                <span class="truncate">{{ $item->order->merchant->name ?? ($item->order->store_name ?: Str::limit($item->order->description, 32)) }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach

                {{-- Pagination Links --}}
                @if($ratings->hasPages())
                    <div class="pt-2">
                        {{ $ratings->links() }}
                    </div>
                @endif
            </div>
        @endif

    </div>
</div>
@endsection

