<?php

namespace App\Mail;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailySalesSummary extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Store $store, public array $summary) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ringkasan penjualan '.$this->store->name.' · '.$this->summary['date']->translatedFormat('d F Y'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.ringkasan-harian');
    }
}
