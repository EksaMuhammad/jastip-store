@extends('layouts.merchant')

@section('title', 'Tambah Produk Baru')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <!-- Breadcrumb & Title -->
    <div>
        <a href="{{ route('merchant.products.index') }}" class="text-xs font-bold text-slate-400 hover:text-slate-600 flex items-center gap-1.5 mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Kembali ke Daftar Produk
        </a>
        <h1 class="font-display font-black text-2xl text-slate-900">Tambah Menu / Produk Baru</h1>
        <p class="text-xs text-slate-500 mt-0.5">Lengkapi nama, harga, deskripsi, dan upload foto produk asli toko Anda.</p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Banner Pintasan Import CSV -->
    <div class="p-4 sm:p-5 rounded-3xl bg-gradient-to-r from-emerald-500/10 via-emerald-500/5 to-white border border-emerald-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-emerald-500 text-white flex items-center justify-center text-lg shrink-0 shadow-sm shadow-emerald-500/20">
                📥
            </div>
            <div>
                <h4 class="text-xs font-black text-slate-800">Punya Puluhan atau Ratusan Menu / Produk?</h4>
                <p class="text-[11px] text-slate-500 mt-0.5">Tidak perlu repot memasukkan satu per satu. Unggah sekaligus menggunakan file Excel/CSV.</p>
            </div>
        </div>
        <button type="button" onclick="document.getElementById('modal-import-products').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5 shrink-0 self-start sm:self-auto cursor-pointer">
            <span>Import CSV Massal ↗</span>
        </button>
    </div>

    <!-- Form Tambah Produk -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
        <form action="{{ route('merchant.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <!-- Upload Foto Produk -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Foto Produk / Menu <span class="text-rose-500">*</span>
                </label>
                <div class="border-2 border-dashed border-slate-200 hover:border-rose-400 rounded-3xl p-6 text-center bg-slate-50 transition cursor-pointer relative" onclick="document.getElementById('image-input').click()">
                    <input 
                        type="file" 
                        name="image" 
                        id="image-input" 
                        accept="image/*" 
                        class="hidden" 
                        onchange="previewProductImage(this)"
                    >
                    <div id="image-placeholder" class="space-y-2">
                        <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center mx-auto shadow-sm text-rose-500">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <p class="text-xs font-bold text-slate-700">Pilih berkas foto atau seret ke sini</p>
                        <p class="text-[10px] text-slate-400">Format: JPG, PNG, WEBP (Maksimal 3MB). Foto akan tampil langsung di pilihan toko pelanggan.</p>
                    </div>
                    <div id="image-preview-container" class="hidden">
                        <img id="image-preview" src="#" alt="Pratinjau Foto" class="max-h-64 mx-auto rounded-2xl object-contain shadow-md">
                        <p class="text-[11px] font-bold text-rose-600 mt-2">Klik lagi untuk mengganti foto</p>
                    </div>
                </div>
            </div>

            <!-- Kategori, Nama & Harga -->
            <div class="space-y-4">
                <div class="space-y-1.5" x-data="{ isNewCategory: false }">
                    <div class="flex items-center justify-between">
                        <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Kategori Produk
                        </label>
                        <div class="flex items-center gap-2.5">
                            <a href="{{ route('merchant.categories.index') }}" target="_blank" class="text-[11px] font-semibold text-slate-400 hover:text-slate-700 hover:underline">
                                Kelola Kategori ↗
                            </a>
                            <button 
                                type="button" 
                                @click="isNewCategory = !isNewCategory"
                                class="text-[11px] font-bold text-rose-600 hover:text-rose-700 hover:underline flex items-center gap-1"
                            >
                                <span x-text="isNewCategory ? '← Pilih kategori yang ada' : '+ Ketik Kategori Baru'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Dropdown Kategori Ada -->
                    <div x-show="!isNewCategory">
                        <select 
                            name="category_id" 
                            id="category_id" 
                            class="w-full border border-slate-200 bg-slate-50 focus:bg-white rounded-2xl px-4 py-3 text-xs font-semibold focus:ring-2 focus:ring-slate-900 focus:outline-none"
                        >
                            <option value="">-- Pilih Kategori yang Ada --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Input Kategori Baru -->
                    <div x-show="isNewCategory" style="display: none;">
                        <input 
                            type="text" 
                            name="new_category_name" 
                            id="new_category_name" 
                            placeholder="Ketik kategori baru (contoh: Rokok / Makanan / Minuman)..." 
                            class="w-full border border-rose-300 bg-rose-50/40 focus:bg-white rounded-2xl px-4 py-3 text-xs font-semibold focus:ring-2 focus:ring-rose-500 focus:outline-none placeholder-slate-400"
                        >
                        <p class="text-[10px] text-slate-400 mt-1">Kategori baru akan otomatis disimpan di toko ini dan dapat dipakai produk lainnya.</p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Nama Menu / Produk <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="name" 
                        id="name" 
                        value="{{ old('name') }}" 
                        required 
                        placeholder="Contoh: Sampoerna A Mild 16 / Onigiri Tuna Mayo..." 
                        class="w-full border border-slate-200 bg-slate-50 focus:bg-white rounded-2xl px-4 py-3 text-xs font-semibold focus:ring-2 focus:ring-slate-900 focus:outline-none"
                    >
                </div>

                <!-- Pengaturan Harga Jual Produk -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50/80 p-4 rounded-3xl border border-slate-200/80">
                    <div class="space-y-1.5">
                        <label for="estimated_price" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Harga Jual Menu / Produk (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-4 top-3 text-xs font-bold text-slate-400">Rp</span>
                            <input 
                                type="number" 
                                name="estimated_price" 
                                id="estimated_price" 
                                value="{{ old('estimated_price') }}" 
                                required 
                                min="1" 
                                placeholder="Contoh: 20000"
                                class="w-full border border-slate-200 bg-white rounded-2xl pl-10 pr-4 py-3 text-xs font-bold text-slate-900 focus:ring-2 focus:ring-slate-900 focus:outline-none"
                            >
                        </div>
                        <p class="text-[10px] text-slate-400">Harga jual menu Anda yang akan tampil dan dibayar langsung oleh customer.</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="discount_price" class="block text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center justify-between">
                            <span>Harga Coret / Promo (Rp)</span>
                            <span class="text-[10px] text-slate-400 font-normal lowercase">(opsional)</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-4 top-3 text-xs font-bold text-rose-500">Rp</span>
                            <input 
                                type="number" 
                                name="discount_price" 
                                id="discount_price" 
                                value="{{ old('discount_price') }}" 
                                min="0" 
                                placeholder="Kosongkan jika tanpa diskon" 
                                class="w-full border border-slate-200 bg-white rounded-2xl pl-10 pr-4 py-3 text-xs font-bold text-rose-600 focus:ring-2 focus:ring-rose-500 focus:outline-none"
                            >
                        </div>
                        <p class="text-[10px] text-slate-400">Jika diisi, harga promo yang akan dibayar customer di aplikasi.</p>
                    </div>
                </div>
            </div>

            <!-- Deskripsi Produk -->
            <div class="space-y-1.5">
                <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Deskripsi / Keterangan Menu (Opsional)
                </label>
                <textarea 
                    name="description" 
                    id="description" 
                    rows="3" 
                    placeholder="Porsi, level kepedasan, varian rasa, atau detail porsi..." 
                    class="w-full border border-slate-200 bg-slate-50 focus:bg-white rounded-2xl p-4 text-xs font-semibold focus:ring-2 focus:ring-slate-900 focus:outline-none"
                >{{ old('description') }}</textarea>
            </div>

            <!-- Pengaturan Status -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80 space-y-3">
                <p class="text-[10px] font-black uppercase tracking-wider text-slate-500">Status Ketersediaan</p>
                <div class="flex flex-col sm:flex-row gap-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_available" value="1" checked class="w-4 h-4 text-slate-900 rounded border-slate-300 focus:ring-slate-900">
                        <span class="text-xs font-bold text-slate-700">Produk Ready (Bisa dipesan sekarang)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_flash_sale" value="1" class="w-4 h-4 text-rose-600 rounded border-slate-300 focus:ring-rose-500">
                        <span class="text-xs font-bold text-slate-700">Tandai Flash Sale</span>
                    </label>
                </div>
            </div>

            <!-- Tombol Submit -->
            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('merchant.products.index') }}" class="px-5 py-3 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-3 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-lg shadow-slate-900/20">
                    Simpan & Terbitkan ke Katalog
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    function previewProductImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('image-placeholder').classList.add('hidden');
                document.getElementById('image-preview').src = e.target.result;
                document.getElementById('image-preview-container').classList.remove('hidden');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function calcDiscountPreview() {
        const origInput = document.getElementById('estimated_price');
        const discInput = document.getElementById('discount_price');
        const card = document.getElementById('discount-preview-card');
        const previewPercent = document.getElementById('preview-percent');
        const previewText = document.getElementById('preview-text');
        const previewOrig = document.getElementById('preview-original');
        const previewFinal = document.getElementById('preview-final');

        const original = parseFloat(origInput.value) || 0;
        const discount = parseFloat(discInput.value) || 0;

        if (original > 0 && discount > 0 && discount < original) {
            const diff = original - discount;
            const percent = Math.round((diff / original) * 100);
            previewPercent.innerText = `-${percent}%`;
            previewText.innerText = `Diskon Aktif! Hemat Rp${diff.toLocaleString('id-ID')}`;
            previewOrig.innerText = `Rp${original.toLocaleString('id-ID')}`;
            previewFinal.innerText = `Rp${discount.toLocaleString('id-ID')}`;
            card.classList.remove('hidden');
        } else {
            card.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', calcDiscountPreview);
</script>

@include('merchant.products.partials.import-modal')
@endsection
