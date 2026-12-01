<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Services\IndonesiaLocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MerchantDashboardController extends Controller
{
    public function index()
    {
        $merchant = Auth::guard('merchant')->user();
        $products = $merchant->products()->latest()->take(5)->get();
        $totalProducts = $merchant->products()->count();
        $availableProducts = $merchant->products()->where('is_available', true)->count();
        $emptyProducts = $merchant->products()->where('is_available', false)->count();

        // Dompet & Riwayat Keuangan Merchant
        $wallet = $merchant->wallet()->firstOrCreate([], ['balance' => 0]);
        $walletBalance = (float) $wallet->balance;

        $recentTransactions = $wallet->transactions()
            ->latest('id')
            ->take(10)
            ->get();

        $totalSalesIncome = (float) $wallet->transactions()
            ->where('type', 'kredit')
            ->where('source', 'merchant_sales')
            ->sum('amount');

        $completedSalesCount = (int) $wallet->transactions()
            ->where('source', 'merchant_sales')
            ->count();

        return view('merchant.dashboard', compact(
            'merchant',
            'products',
            'totalProducts',
            'availableProducts',
            'emptyProducts',
            'wallet',
            'walletBalance',
            'recentTransactions',
            'totalSalesIncome',
            'completedSalesCount'
        ));
    }

    public function profile()
    {
        $merchant = Auth::guard('merchant')->user();
        return view('merchant.profile', compact('merchant'));
    }

    public function updateProfile(Request $request)
    {
        $merchant = Auth::guard('merchant')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'phone_number' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('merchants', 'public');
            $validated['image'] = '/storage/' . $path;
        }

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $validated['latitude'] = (float) $request->input('latitude');
            $validated['longitude'] = (float) $request->input('longitude');
        } elseif ($validated['address'] !== $merchant->address || !$merchant->latitude || !$merchant->longitude) {
            $coords = IndonesiaLocationService::geocodeAddress($validated['address'], $validated['name']);
            if ($coords) {
                $validated['latitude'] = $coords['lat'];
                $validated['longitude'] = $coords['lng'];
            }
        }

        $merchant->update($validated);

        return back()->with('success', 'Profil toko berhasil diperbarui!');
    }
}
