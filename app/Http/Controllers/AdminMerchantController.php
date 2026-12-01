<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Merchant;
use App\Services\IndonesiaLocationService;
use Illuminate\Support\Facades\Hash;

class AdminMerchantController extends Controller
{
    public function index()
    {
        $merchants = Merchant::withCount('products')
            ->with(['wallet'])
            ->latest()
            ->paginate(10);

        $totalMerchantBalance = (float) \App\Models\Wallet::where('owner_role', 'merchant')->sum('balance');
        $totalActiveMerchants = Merchant::where('is_active', true)
            ->whereNotNull('email')
            ->whereNotNull('password')
            ->count();

        return view('admin.merchants.index', compact('merchants', 'totalMerchantBalance', 'totalActiveMerchants'));
    }

    public function transactions(Request $request, Merchant $merchant)
    {
        $wallet = $merchant->wallet()->firstOrCreate([], ['balance' => 0]);
        $transactions = $wallet->transactions()->latest('id')->paginate(15);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'merchant' => $merchant->only(['id', 'name', 'type', 'is_active']),
                'balance' => (float) $wallet->balance,
                'transactions' => $transactions->items(),
            ]);
        }

        return view('admin.merchants.transactions', compact('merchant', 'wallet', 'transactions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:food,mart',
            'address' => 'required|string',
            'email' => 'required|email|unique:merchants,email',
            'password' => 'required|string|min:6',
            'phone_number' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'image' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $request->has('is_active');

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $validated['latitude'] = (float) $request->input('latitude');
            $validated['longitude'] = (float) $request->input('longitude');
        } elseif ($coords = IndonesiaLocationService::geocodeAddress($validated['address'], $validated['name'])) {
            $validated['latitude'] = $coords['lat'];
            $validated['longitude'] = $coords['lng'];
        }

        Merchant::create($validated);

        return redirect()->route('admin.merchants.index')->with('success', 'Mitra Merchant dan akun login berhasil didaftarkan.');
    }

    public function update(Request $request, Merchant $merchant)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:food,mart',
            'address' => 'required|string',
            'email' => 'required|email|unique:merchants,email,' . $merchant->id,
            'password' => 'nullable|string|min:6',
            'phone_number' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'image' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['is_active'] = $request->has('is_active');

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $validated['latitude'] = (float) $request->input('latitude');
            $validated['longitude'] = (float) $request->input('longitude');
        } elseif ($validated['address'] !== $merchant->address || !$merchant->latitude || !$merchant->longitude) {
            if ($coords = IndonesiaLocationService::geocodeAddress($validated['address'], $validated['name'])) {
                $validated['latitude'] = $coords['lat'];
                $validated['longitude'] = $coords['lng'];
            }
        }

        $merchant->update($validated);

        return redirect()->route('admin.merchants.index')->with('success', 'Data Mitra Merchant berhasil diperbarui.');
    }

    public function destroy(Merchant $merchant)
    {
        // Delete all products associated
        $merchant->products()->delete();
        $merchant->delete();

        return redirect()->route('admin.merchants.index')->with('success', 'Merchant dan semua produk di dalamnya berhasil dihapus.');
    }
}
