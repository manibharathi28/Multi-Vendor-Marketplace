<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\VendorStore;
use App\Events\VendorStoreApproved;

class StoreController extends Controller
{
    /**
     * Display a listing of all stores.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', VendorStore::class);

        $stores = VendorStore::with('user')
            ->when($request->status, function ($query, $status) {
                if ($status === 'pending') {
                    return $query->pending();
                } elseif ($status === 'approved') {
                    return $query->approved();
                } elseif ($status === 'rejected') {
                    return $query->rejected();
                }
                return $query;
            })
            ->latest()
            ->paginate(10);

        return inertia('Admin/Stores/Index', [
            'stores' => $stores,
            'filters' => $request->only(['status'])
        ]);
    }

    /**
     * Display the specified store.
     */
    public function show(VendorStore $store)
    {
        $this->authorize('view', $store);

        $store->load('user');

        return inertia('Admin/Stores/Show', [
            'store' => $store
        ]);
    }

    /**
     * Approve the specified store.
     */
    public function approve(VendorStore $store)
    {
        $this->authorize('approve', $store);

        $store->approve();

        // Dispatch event for email notification
        VendorStoreApproved::dispatch($store);

        return redirect()->back()
            ->with('success', 'Store approved successfully! Vendor has been notified.');
    }

    /**
     * Reject the specified store.
     */
    public function reject(Request $request, VendorStore $store)
    {
        $this->authorize('reject', $store);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000']
        ]);

        $store->update([
            'status' => 'rejected'
        ]);

        // TODO: Send rejection email with reason

        return redirect()->back()
            ->with('success', 'Store rejected. Reason: ' . $validated['rejection_reason']);
    }

    /**
     * Remove the specified store from storage.
     */
    public function destroy(VendorStore $store)
    {
        $this->authorize('delete', $store);

        // Delete associated files
        if ($store->logo) {
            \Storage::disk('public')->delete($store->logo);
        }

        if ($store->banner) {
            \Storage::disk('public')->delete($store->banner);
        }

        $store->delete();

        return redirect()->route('admin.stores.index')
            ->with('success', 'Store deleted successfully!');
    }

    /**
     * Get store statistics for admin dashboard.
     */
    public function stats()
    {
        $this->authorize('viewAny', VendorStore::class);

        $stats = [
            'total_stores' => VendorStore::count(),
            'pending_stores' => VendorStore::pending()->count(),
            'approved_stores' => VendorStore::approved()->count(),
            'rejected_stores' => VendorStore::rejected()->count(),
            'recent_pending' => VendorStore::pending()
                ->with('user')
                ->latest()
                ->take(5)
                ->get()
        ];

        return response()->json($stats);
    }
}
