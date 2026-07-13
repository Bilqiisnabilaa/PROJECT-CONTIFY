<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentChannel;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * GET /api/orders/{order}/payment
     */
    public function show(Order $order)
    {
        $payment = $order->latestPayment;

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada pembayaran.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $payment->load('method', 'channel')
        ]);
    }

    /**
     * POST /api/orders/{order}/payment
     */
    public function store(Request $request, Order $order)
    {
        $request->validate([
            'payment_channel_id' => 'required|exists:payment_channels,id',
        ]);

        $channel = PaymentChannel::findOrFail(
            $request->payment_channel_id
        );

        $payment = $this->paymentService
            ->createPendingPayment($order, $channel);

        return response()->json([
            'success' => true,
            'message' => 'Payment berhasil dibuat.',
            'data' => $payment->load('method', 'channel')
        ]);
    }

    /**
     * POST /api/payments/{payment}/upload-proof
     */
    public function uploadProof(Request $request, Payment $payment)
    {
        $request->validate([
            'proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $path = $request->file('proof')
            ->store('payment-proofs', 'public');

        $meta = $payment->metadata ?? [];

        $meta['proof'] = $path;

        $payment->update([
            'metadata' => $meta,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diupload.',
            'data' => [
                'payment_id' => $payment->id,
                'proof' => $path,
            ]
        ]);
    }
    public function verify(Payment $payment)
    {
        $payment = $this->paymentService->markAsPaid($payment);

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran berhasil diverifikasi.',
            'data' => $payment,
        ]);
    }
}