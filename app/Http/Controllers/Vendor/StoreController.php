<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\VendorStore;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    /**
     * Display the vendor's store.
     */
    public function index()
    {
        $user = auth()->user();
        
        // Check if user has a store
        if (!$user->hasVendorStore()) {
            return inertia('Vendor/Store/Create', [
                'canCreateStore' => $user->can('create', VendorStore::class)
            ]);
        }

        $store = $user->vendorStore;
        
        // Policy check - vendor can only view their own store
        $this->authorize('view', $store);

        return inertia('Vendor/Store/Show', [
            'store' => $store
        ]);
    }

    /**
     * Show the form for creating a new store.
     */
    public function create()
    {
        $this->authorize('create', VendorStore::class);

        return inertia('Vendor/Store/Create');
    }

    /**
     * Store a newly created store in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', VendorStore::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:4096'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
        ]);

        // Handle file uploads
        $logoPath = null;
        $bannerPath = null;

        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('stores/logos', 'public');
        }

        if ($request->hasFile('banner')) {
            $bannerPath = $request->file('banner')->store('stores/banners', 'public');
        }

        // Create store for authenticated user
        $store = auth()->user()->vendorStore()->create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'logo' => $logoPath,
            'banner' => $bannerPath,
            'commission_rate' => $validated['commission_rate'],
            'status' => 'pending', // All new stores start as pending
        ]);

        return redirect()->route('vendor.store.index')
            ->with('success', 'Store submitted for approval! We will review it within 24-48 hours.');
    }

    /**
     * Show the form for editing the vendor's store.
     */
    public function edit(VendorStore $store)
    {
        $this->authorize('update', $store);

        return inertia('Vendor/Store/Edit', [
            'store' => $store
        ]);
    }

    /**
     * Update the vendor's store in storage.
     */
    public function update(Request $request, VendorStore $store)
    {
        $this->authorize('update', $store);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:4096'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
        ]);

        // Handle file uploads
        $logoPath = $store->logo;
        $bannerPath = $store->banner;

        if ($request->hasFile('logo')) {
            // Delete old logo
            if ($store->logo) {
                Storage::disk('public')->delete($store->logo);
            }
            $logoPath = $request->file('logo')->store('stores/logos', 'public');
        }

        if ($request->hasFile('banner')) {
            // Delete old banner
            if ($store->banner) {
                Storage::disk('public')->delete($store->banner);
            }
            $bannerPath = $request->file('banner')->store('stores/banners', 'public');
        }

        // Update store
        $store->update([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'logo' => $logoPath,
            'banner' => $bannerPath,
            'commission_rate' => $validated['commission_rate'],
        ]);

        return redirect()->route('vendor.store.index')
            ->with('success', 'Store updated successfully!');
    }
}
