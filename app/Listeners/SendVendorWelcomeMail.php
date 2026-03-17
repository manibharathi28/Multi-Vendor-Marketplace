<?php

namespace App\Listeners;

use App\Events\VendorStoreApproved;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use App\Mail\VendorStoreApprovedMail;

class SendVendorWelcomeMail implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(VendorStoreApproved $event): void
    {
        $store = $event->store;
        $vendor = $store->user;

        // Send welcome email to vendor
        Mail::to($vendor->email)->send(new VendorStoreApprovedMail($store));
    }
}
