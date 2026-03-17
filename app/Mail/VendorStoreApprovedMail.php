<?php

namespace App\Mail;

use App\Models\VendorStore;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VendorStoreApprovedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public VendorStore $store;

    /**
     * Create a new message instance.
     */
    public function __construct(VendorStore $store)
    {
        $this->store = $store;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🎉 Your Store Has Been Approved!',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.vendor-store-approved',
            with: [
                'storeName' => $this->store->name,
                'storeUrl' => route('shop.show', $this->store->slug),
                'vendorName' => $this->store->user->name,
                'commissionRate' => $this->store->commission_rate,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
