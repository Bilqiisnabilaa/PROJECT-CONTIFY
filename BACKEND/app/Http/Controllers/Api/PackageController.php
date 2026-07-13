<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServicePackage;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    /**
     * Menampilkan semua paket
     */
    public function index()
    {
        $packages = ServicePackage::with('category')
            ->where('is_active', true)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar paket berhasil diambil.',
            'data' => $packages
        ]);
    }

    /**
     * Menampilkan detail paket
     */
    public function show(ServicePackage $package)
    {
        $package->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Detail paket berhasil diambil.',
            'data' => $package
        ]);
    }

    /**
     * Tambah paket
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_category_id' => 'required|exists:service_categories,id',
            'code' => 'required|string|max:50|unique:service_packages',
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:service_packages',
            'description' => 'nullable|string',
            'includes' => 'nullable|array',
            'base_price' => 'required|integer|min:0',
            'regular_days' => 'required|integer|min:1',
            'fast_days' => 'nullable|integer|min:1',
            'express_days' => 'nullable|integer|min:1',
            'fast_fee_percent' => 'required|numeric|min:0',
            'express_fee_percent' => 'required|numeric|min:0',
            'revision_limit' => 'required|integer|min:0',
            'total_slot' => 'required|integer|min:1',
            'freelancer_fee_percent' => 'required|numeric|min:0|max:100',
            'is_active' => 'boolean'
        ]);

        $package = ServicePackage::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Paket berhasil ditambahkan.',
            'data' => $package
        ], 201);
    }

    /**
     * Update paket
     */
    public function update(Request $request, ServicePackage $package)
    {
        $validated = $request->validate([
            'service_category_id' => 'required|exists:service_categories,id',
            'code' => 'required|string|max:50|unique:service_packages,code,' . $package->id,
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:service_packages,slug,' . $package->id,
            'description' => 'nullable|string',
            'includes' => 'nullable|array',
            'base_price' => 'required|integer|min:0',
            'regular_days' => 'required|integer|min:1',
            'fast_days' => 'nullable|integer|min:1',
            'express_days' => 'nullable|integer|min:1',
            'fast_fee_percent' => 'required|numeric|min:0',
            'express_fee_percent' => 'required|numeric|min:0',
            'revision_limit' => 'required|integer|min:0',
            'total_slot' => 'required|integer|min:1',
            'freelancer_fee_percent' => 'required|numeric|min:0|max:100',
            'is_active' => 'boolean'
        ]);

        $package->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Paket berhasil diperbarui.',
            'data' => $package
        ]);
    }

    /**
     * Hapus paket
     */
    public function destroy(ServicePackage $package)
    {
        $package->delete();

        return response()->json([
            'success' => true,
            'message' => 'Paket berhasil dihapus.'
        ]);
    }
}