<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderAsset;
use App\Models\Payment;
use App\Models\ServicePackage;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\CodeGenerator;
use App\Services\OrderPricingService;
use App\Services\PaymentService;
use App\Services\ProductionSlotService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * GET /api/orders
     */
    public function index(Request $request)
    {
        $orders = Order::query()
            ->forClient($request->user()->id)
            ->with([
                'package.category',
                'freelancer',
                'latestPayment',
                'currentSubmission.files',
                'activeRevision',
            ])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar order berhasil diambil.',
            'data' => $orders,
        ]);
    }

    /**
     * GET /api/orders/{order}
     */
    public function show(Request $request, Order $order)
    {
        if ($order->client_id != $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        $order->load([
            'package.category',
            'freelancer',
            'latestPayment',
            'currentSubmission.files',
            'activeRevision',
            'assets',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Detail order berhasil diambil.',
            'data' => $order,
        ]);
    }

    /**
     * POST /api/orders
     */
    public function store(
        Request $request,
        CodeGenerator $codes,
        OrderPricingService $pricing,
        ProductionSlotService $slots,
        PaymentService $payments
    )
    {
        $data = $request->validate([

            'service_package_id' => [
                'required',
                'integer',
                'exists:service_packages,id',
            ],

            'title' => [
                'required',
                'string',
                'max:180',
            ],

            'business_name' => [
                'required',
                'string',
                'max:120',
            ],

            'product_description' => [
                'required',
                'string',
                'max:15000',
            ],

            'target_audience' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'visual_reference' => [
                'nullable',
                'string',
                'max:255',
            ],

            'brief' => [
                'nullable',
                'string',
                'max:15000',
            ],

            'platform' => [
                'nullable',
                'string',
                'max:50',
            ],

            'content_size' => [
                'nullable',
                'string',
                'max:50',
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            'speed_type' => [
                'required',
                Rule::in($pricing->validSpeedTypes()),
            ],

            'booking_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'voucher_code' => [
                'nullable',
                'string',
                'max:30',
            ],

            'payment_channel_id' => [
                'required',
                'integer',
                'exists:payment_channels,id',
            ],

            'assets' => [
                'nullable',
                'array',
                'max:10',
            ],

            'assets.*' => [
                'file',
                'max:51200',
                'mimes:jpg,jpeg,png,pdf,zip,mp4,mov,doc,docx',
            ],

        ]);
        $package = ServicePackage::query()
            ->where('is_active', true)
            ->findOrFail($data['service_package_id']);

        $voucher = null;

        if (!empty($data['voucher_code'])) {

            $voucher = Voucher::query()
                ->whereRaw('UPPER(code) = ?', [
                    strtoupper(trim($data['voucher_code']))
                ])
                ->first();

            if (!$voucher) {

                throw ValidationException::withMessages([
                    'voucher_code' => 'Voucher tidak ditemukan.'
                ]);

            }

        }

        $bookingDate = Carbon::parse($data['booking_date']);

        $quote = $pricing->calculate(

            $package,

            $data['quantity'],

            $data['speed_type']

        );

        $quote = $pricing->calculate(
            $package,
            $data['quantity'],
            $data['speed_type'],
            $voucher
        );

        $slot = $slots->reserve(
            $package,
            $bookingDate
        );

        $deadline = $pricing->deadline(
            $package,
            $data['speed_type'],
            $bookingDate
        );
        
        DB::beginTransaction();

        try { 
            $order = Order::create([

                'order_code' => $codes->order(),
                'client_id' => $request->user()->id,

                'service_package_id' => $package->id,

                'production_slot_id' => $slot->id,

                'voucher_id' => $voucher?->id,

                'title' => $data['title'],

                'business_name' => $data['business_name'],

                'product_description' => $data['product_description'],

                'target_audience' => $data['target_audience'],

                'visual_reference' => $data['visual_reference'],

                'brief' => $data['brief'],

                'platform' => $data['platform'],

                'content_size' => $data['content_size'],

                'quantity' => $data['quantity'],

                'speed_type' => $data['speed_type'],

                'booking_date' => $bookingDate,

                'start_date' => $bookingDate,

                'deadline_at' => $deadline,

                'base_price' => $quote['base_price'],

                'speed_fee' => $quote['speed_fee'],

                'subtotal' => $quote['subtotal'],

                'discount_amount' => $quote['discount_amount'],

                'total_amount' => $quote['total_amount'],

                'freelancer_earning' => $quote['freelancer_earning'],

                'platform_margin' => $quote['platform_margin'],

                'revision_limit' => $quote['revision_limit'],

                'revision_used' => 0,

                'status' => Order::STATUS_PENDING_PAYMENT,

            ]); 
        DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order berhasil dibuat.',
                'data' => $order->load([
                    'package.category',
                    'assets']),
            ], 201);

        } catch (\Throwable $e) {

            DB::rollBack();

            if (isset($slot)) {
                $slots->release($slot);
            }

            throw $e;
        }
    }

    /**
     * PUT /api/orders/{order}
     */
    /**
 * PUT /api/orders/{order}
 */
public function update(
    Request $request,
    Order $order,
    OrderPricingService $pricing
)
{
    // Pastikan order milik user yang login
    if ($order->client_id != $request->user()->id) {
        return response()->json([
            'success' => false,
            'message' => 'Order tidak ditemukan.',
        ], 404);
    }

    // Hanya boleh diubah jika belum dibayar
    if ($order->status !== Order::STATUS_PENDING_PAYMENT) {
        return response()->json([
            'success' => false,
            'message' => 'Order tidak dapat diubah karena sudah diproses.',
        ], 422);
    }

    $data = $request->validate([

        'title' => [
            'required',
            'string',
            'max:180',
        ],

        'business_name' => [
            'required',
            'string',
            'max:120',
        ],

        'product_description' => [
            'required',
            'string',
            'max:15000',
        ],

        'target_audience' => [
            'nullable',
            'string',
            'max:3000',
        ],

        'visual_reference' => [
            'nullable',
            'string',
            'max:255',
        ],

        'brief' => [
            'nullable',
            'string',
            'max:15000',
        ],

        'platform' => [
            'nullable',
            'string',
            'max:50',
        ],

        'content_size' => [
            'nullable',
            'string',
            'max:50',
        ],

        'quantity' => [
            'required',
            'integer',
            'min:1',
            'max:100',
        ],

        'speed_type' => [
            'required',
            Rule::in($pricing->validSpeedTypes()),
        ],
    ]);

    // Ambil paket yang dipakai order
    $package = ServicePackage::findOrFail($order->service_package_id);

    // Hitung ulang harga
    $quote = $pricing->calculate(
        $package,
        $data['quantity'],
        $data['speed_type']
    );

    // Update data order
    $order->update([

        'title' => $data['title'],

        'business_name' => $data['business_name'],

        'product_description' => $data['product_description'],

        'target_audience' => $data['target_audience'],

        'visual_reference' => $data['visual_reference'],

        'brief' => $data['brief'],

        'platform' => $data['platform'],

        'content_size' => $data['content_size'],

        'quantity' => $data['quantity'],

        'speed_type' => $data['speed_type'],

        'base_price' => $quote['base_price'],

        'speed_fee' => $quote['speed_fee'],

        'subtotal' => $quote['subtotal'],

        'discount_amount' => $quote['discount_amount'],

        'total_amount' => $quote['total_amount'],

        'freelancer_earning' => $quote['freelancer_earning'],

        'platform_margin' => $quote['platform_margin'],

        'revision_limit' => $quote['revision_limit'],
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Order berhasil diperbarui.',
        'data' => $order->fresh()->load('package.category'),
    ]);
}

    /**
     * DELETE /api/orders/{order}
     */
    public function destroy(Request $request, Order $order)
    {
        if ($order->client_id != $request->user()->id) {

            return response()->json([
                'success' => false,
                'message' => 'Order tidak ditemukan.',
            ],404);

        }

        if ($order->status != Order::STATUS_PENDING_PAYMENT) {

            return response()->json([
                'success'=>false,
                'message'=>'Order yang sudah diproses tidak dapat dihapus.',
            ],400);

        }

        DB::beginTransaction();

        try{

            $slot = $order->productionSlot;

            if($slot){

                app(ProductionSlotService::class)->release($slot);

            }

            foreach($order->assets as $asset){

                if(Storage::disk('public')->exists($asset->file_path)){

                    Storage::disk('public')->delete($asset->file_path);

                }

                $asset->delete();

            }

            Payment::where('order_id',$order->id)->delete();

            VoucherUsage::where('order_id',$order->id)->delete();

            $order->delete();

            DB::commit();

            return response()->json([
                'success'=>true,
                'message'=>'Order berhasil dihapus.'
            ]);

        }

        catch(\Throwable $e){

            DB::rollBack();

            throw $e;

        }
    }
}