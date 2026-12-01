<!-- Modal Import CSV Produk Toko -->
<div id="modal-import-products" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="document.getElementById('modal-import-products').classList.add('hidden')"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-100">
            <form action="{{ route('merchant.products.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="p-6 sm:p-8 space-y-6">
                    <!-- Header Modal -->
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                                📥
                            </div>
                            <div>
                                <h3 class="font-display font-black text-lg text-slate-800">Import Produk Massal</h3>
                                <p class="text-xs text-slate-400">Unggah daftar menu/produk toko sekaligus menggunakan file CSV</p>
                            </div>
                        </div>
                        <button type="button" onclick="document.getElementById('modal-import-products').classList.add('hidden')" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center transition">
                            ✕
                        </button>
                    </div>

                    <!-- Template Info & Download -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Format File CSV</span>
                            <a href="{{ route('merchant.products.import.template') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                <span>Unduh Format CSV Contoh</span>
                            </a>
                        </div>
                        <ul class="text-[11px] text-slate-500 space-y-1 list-disc list-inside">
                            <li>Kolom wajib: <b>nama_produk</b>, <b>harga</b> (harga jual normal ke customer)</li>
                            <li>Kolom opsional: <b>kategori</b>, <b>deskripsi</b>, <b>harga_diskon</b>, <b>status</b> (<code>ready</code> / <code>habis</code>)</li>
                            <li>Kategori yang belum terdaftar akan <b>otomatis dibuatkan</b> untuk toko Anda.</li>
                            <li>Sistem otomatis menghitung untung bersih (HPP) toko Anda sesuai ketentuan margin platform.</li>
                            <li>Foto produk dapat Anda lengkapi kapan saja setelah diimpor lewat tombol <i>Edit</i> produk.</li>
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
                    <button type="button" onclick="document.getElementById('modal-import-products').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-white font-bold text-xs transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Mulai Impor Produk</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

