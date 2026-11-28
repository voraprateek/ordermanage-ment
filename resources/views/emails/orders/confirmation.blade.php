<h2>Order Confirmation</h2>

<p>Hello {{ $order->user->name }},</p>

<p>Your order has been placed successfully.</p>

<p>
    <strong>Order ID:</strong> #{{ $order->id }}
</p>

<p>
    <strong>Order Status:</strong> {{ $order->status->value }}
</p>

<h3>Order Items</h3>

<table border="1" cellpadding="8" cellspacing="0">
    <thead>
        <tr>
            <th>Product</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $item->unit_price }}</td>
                <td>{{ $item->line_total }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<h3>Order Total: {{ $order->total_amount }}</h3>

<p>Thank you for shopping with us!</p>
