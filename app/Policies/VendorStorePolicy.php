<?php

namespace App\Policies;

use Illuminate\Auth\Access\Response;
use App\Models\VendorStore;
use App\Models\User;

class VendorStorePolicy
{
    /**
     * Determine whether the user can view any stores.
     * Admins can view all stores, vendors can view their own, buyers can view approved stores.
     */
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('admin')) {
            return true; // Admins can view all stores
        }
        
        if ($user->hasRole('vendor')) {
            return true; // Vendors can view their own store(s)
        }
        
        if ($user->hasRole('buyer')) {
            return true; // Buyers can view approved stores (filtered in controller)
        }
        
        return false;
    }

    /**
     * Determine whether the user can view the specific store.
     */
    public function view(User $user, VendorStore $vendorStore): bool
    {
        if ($user->hasRole('admin')) {
            return true; // Admins can view any store
        }
        
        if ($user->hasRole('vendor')) {
            return $vendorStore->user_id === $user->id; // Vendors can only view their own store
        }
        
        if ($user->hasRole('buyer')) {
            return $vendorStore->isApproved(); // Buyers can only view approved stores
        }
        
        return false;
    }

    /**
     * Determine whether the user can create a store.
     * Only vendors can create stores, and only if they don't already have one.
     */
    public function create(User $user): bool
    {
        if (!$user->hasRole('vendor')) {
            return false; // Only vendors can create stores
        }
        
        return !$user->hasVendorStore(); // Only one store per vendor
    }

    /**
     * Determine whether the user can update the store.
     * Store owners can update their own store, admins can update any store.
     */
    public function update(User $user, VendorStore $vendorStore): bool
    {
        if ($user->hasRole('admin')) {
            return true; // Admins can update any store
        }
        
        if ($user->hasRole('vendor')) {
            return $vendorStore->user_id === $user->id; // Vendors can only update their own store
        }
        
        return false; // Buyers cannot update stores
    }

    /**
     * Determine whether the user can delete the store.
     * Only admins can delete stores (for data integrity).
     */
    public function delete(User $user, VendorStore $vendorStore): bool
    {
        return $user->hasRole('admin'); // Only admins can delete stores
    }

    /**
     * Determine whether the user can approve the store.
     * Only admins can approve stores.
     */
    public function approve(User $user, VendorStore $vendorStore): bool
    {
        return $user->hasRole('admin') && $vendorStore->isPending();
    }

    /**
     * Determine whether the user can reject the store.
     * Only admins can reject stores.
     */
    public function reject(User $user, VendorStore $vendorStore): bool
    {
        return $user->hasRole('admin') && $vendorStore->isPending();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, VendorStore $vendorStore): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, VendorStore $vendorStore): bool
    {
        return $user->hasRole('admin');
    }
}
