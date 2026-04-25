<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Receipt</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #1f2937; }
        h1 { margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
    </style>
</head>
<body>
    <h1>BVA - Bureau Visa Alger</h1>
    <p>Reference: {{ $order->reference }}</p>
    <p>Agent: {{ $order->agent->name }}</p>
    <p>Service: {{ $order->service->name }}</p>
    <p>Total: {{ number_format((float) $order->total_amount, 2) }} DZD</p>
    <p>Payment Status: {{ strtoupper($order->payment_status) }}</p>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>First Name</th>
                <th>Last Name</th>
                <th>Phone</th>
                <th>Passport</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->members as $index => $member)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $member->first_name }}</td>
                    <td>{{ $member->last_name }}</td>
                    <td>{{ $member->phone ?? '-' }}</td>
                    <td>{{ $member->passport_number ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
