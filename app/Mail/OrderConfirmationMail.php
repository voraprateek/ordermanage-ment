<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

class OrderConfirmationMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly Order $order
    ) {}

    public function build(): static
    {
        return $this->subject(
            'Order Confirmation - #' . $this->order->id
        )->view('emails.orders.confirmation');
    }
}
