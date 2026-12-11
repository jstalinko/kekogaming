<?php

namespace App\Http\Controllers\API;

use App\Events\OrderProcessed;
use App\Http\Controllers\Controller;
use App\Models\Mutasi;
use App\Models\Orders;
use App\Models\PaymentGateway;
use App\Models\Products;
use App\Models\Promo;
use App\Models\User;
use App\Services\ReferralService;
use Ibnuhalimm\LaravelTripay\Facades\Tripay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class TriPayController extends Controller
{
    /**
     * Return active payment gateways from database for the storefront order page.
     * Balance payment (kekowallet) is ONLY included for authenticated users.
     */
    public function channels(Request $request, $chann = null)
    {
        $isLoggedIn = auth()->check();
        $userBalance = $isLoggedIn ? (int) auth()->user()->balance : 0;
        $amount = $request->filled('amount') && is_numeric($request->query('amount'))
            ? max(0, (int) round((float) $request->query('amount')))
            : null;

        $query = PaymentGateway::active()
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');

        if ($chann !== null && trim((string) $chann) !== '') {
            $query->where('code', strtoupper(trim((string) $chann)));
        }

        $gateways = $query->get();
        $channels = [];

        foreach ($gateways as $gateway) {
            if ($gateway->isBalance() && !$isLoggedIn) {
                continue;
            }

            if ($amount !== null && $amount > 0 && !$gateway->supportsAmount($amount)) {
                continue;
            }

            $channels[] = $gateway->toChannelPayload();
        }

        return response()->json([
            'success' => true,
            'authenticated' => $isLoggedIn,
            'user_balance' => $userBalance,
            'has_pin' => $isLoggedIn ? auth()->user()->hasPin() : false,
            'data' => $channels,
        ], 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * Return payment instructions/details for automatic (TriPay), manual, or balance orders.
     */
    public function transactionDetail(Request $request)
    {
        $reference = (string) $request->reference;
        $order = Orders::where('reference', $reference)->first();

        if ($order && (str_starts_with($reference, 'MANUAL-') || str_starts_with($reference, 'KEKOWALLET') || str_starts_with($reference, 'TDYWALLET'))) {
            $gateway = PaymentGateway::where('code', $order->payment_method)->first();
            $steps = $gateway ? $gateway->instructionSteps() : [];

            if (str_starts_with($reference, 'KEKOWALLET') || str_starts_with($reference, 'TDYWALLET')) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'reference' => $order->reference,
                        'merchant_ref' => $order->invoice,
                        'payment_method' => $order->payment_method,
                        'payment_name' => $gateway?->name ?? 'Saldo Akun',
                        'payment_mode' => PaymentGateway::MODE_BALANCE,
                        'pay_code' => 'LUNAS (SALDO AKUN)',
                        'qr_url' => null,
                        'pay_url' => null,
                        'amount' => (int) $order->total,
                        'status' => strtoupper($order->status),
                        'instructions' => [
                            [
                                'title' => 'Pembayaran via Saldo Akun',
                                'steps' => ['Saldo akun Anda telah terpotong secara otomatis dan pesanan sedang diproses.'],
                            ],
                        ],
                    ],
                ], 200, [], JSON_PRETTY_PRINT);
            }

            if (empty($steps)) {
                $steps = [
                    'Transfer tepat sebesar ' . rupiah($order->total) . ' ke tujuan pembayaran di atas.',
                    'Pastikan nama pemilik rekening / QRIS sudah sesuai sebelum mengirim dana.',
                    'Setelah transfer selesai, simpan bukti transfer dan tunggu konfirmasi admin.',
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'reference' => $order->reference,
                    'merchant_ref' => $order->invoice,
                    'payment_method' => $order->payment_method,
                    'payment_name' => $gateway?->name ?? $order->payment_method,
                    'payment_mode' => PaymentGateway::MODE_MANUAL,
                    'pay_code' => $gateway?->account_number,
                    'account_name' => $gateway?->account_name,
                    'qr_url' => $gateway?->resolvedQrImageUrl(),
                    'pay_url' => null,
                    'amount' => (int) $order->total,
                    'status' => strtoupper($order->status),
                    'instructions' => [
                        [
                            'title' => 'Cara Pembayaran Manual (' . ($gateway?->name ?? $order->payment_method) . ')',
                            'steps' => $steps,
                        ],
                    ],
                ],
            ], 200, [], JSON_PRETTY_PRINT);
        }

        try {
            $data = Tripay::transactionDetails($reference);
            return response()->json($data, 200, [], JSON_PRETTY_PRINT);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat detail pembayaran.',
            ], 200, [], JSON_PRETTY_PRINT);
        }
    }

    /**
     * Create a new transaction with strict server-side pricing, fee calculation,
     * payment gateway validation, and atomic balance deduction.
     */
    public function makeTransaction(Request $request)
    {
        if (auth()->check() && auth()->user()->level === 'banned') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda telah diblokir.',
            ], 403);
        }

        $product = Products::with('service')->find($request->pid);
        if (!$product || !$product->service || !$product->service->active) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 200);
        }

        // Validate target account data and phone
        $orderData = $request->input('data');
        if (!is_array($orderData)) {
            return response()->json([
                'success' => false,
                'message' => 'Data tujuan pesanan tidak valid',
            ], 200);
        }
        $requiredFields = max(0, (int) $product->service->required_form);
        if ($requiredFields > 0) {
            for ($i = 0; $i < $requiredFields; $i++) {
                if (!isset($orderData[$i]) || trim((string) $orderData[$i]) === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Lengkapi data tujuan pesanan terlebih dahulu',
                    ], 200);
                }
            }
        }

        $phone = preg_replace('/[^0-9+]/', '', trim((string) $request->input('phone', '')));
        if ($phone === '' || strlen($phone) < 8 || strlen($phone) > 20) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp tidak valid',
            ], 200);
        }

        // Server-authoritative base product price (never trust client-sent price/amount)
        $originalPrice = isReseller() ? $product->effectiveResellerPrice() : (int) $product->price;
        if ($originalPrice <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Harga produk tidak valid',
            ], 200);
        }

        // Validate optional promo/voucher code with strict server-side discount calculation
        $rawPromoCode = trim((string) $request->input('promo_code', ''));
        $promo = null;
        $discountAmount = 0;
        $discountedPrice = $originalPrice;

        if ($rawPromoCode !== '') {
            $promo = Promo::findByCode($rawPromoCode);
            if (!$promo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode voucher tidak ditemukan.',
                ], 200);
            }

            $promoEval = $promo->evaluateForAmount($originalPrice);
            if (!$promoEval['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => $promoEval['message'],
                ], 200);
            }

            $discountAmount = (int) $promoEval['discount'];
            $discountedPrice = (int) $promoEval['final_price'];
        }

        if ($request->filled('price') && (int) round((float) $request->input('price')) !== $originalPrice) {
            session()->flash('error', 'Gagal membuat pesanan, silakan coba lagi');
            return response()->json([
                'success' => false,
                'message' => 'Price not match',
            ], 200);
        }

        if ($request->filled('discount') && (int) round((float) $request->input('discount')) !== $discountAmount) {
            session()->flash('error', 'Gagal membuat pesanan, silakan coba lagi');
            return response()->json([
                'success' => false,
                'message' => 'Discount not match',
            ], 200);
        }

        if ($request->filled('amount') && (int) round((float) $request->input('amount')) !== $discountedPrice) {
            session()->flash('error', 'Gagal membuat pesanan, silakan coba lagi');
            return response()->json([
                'success' => false,
                'message' => 'Price not match',
            ], 200);
        }

        // Resolve and verify active payment gateway from DB
        $rawPaymentCode = trim((string) $request->input('payment_method', ''));
        if ($rawPaymentCode === '') {
            return response()->json([
                'success' => false,
                'message' => 'Metode pembayaran wajib dipilih',
            ], 200);
        }

        $gateway = PaymentGateway::where('code', $rawPaymentCode)
            ->orWhere('code', strtoupper($rawPaymentCode))
            ->orWhere('code', strtolower($rawPaymentCode))
            ->first();

        if (!$gateway || !$gateway->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Metode pembayaran tidak tersedia atau sedang nonaktif',
            ], 200);
        }

        // Enforce login-only rule for balance payment
        if ($gateway->isBalance() && !auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Login required for this payment method',
            ], 200);
        }

        // Enforce gateway min/max transaction limits against actual payable subtotal (after discount)
        if (!$gateway->supportsAmount($discountedPrice)) {
            $limitMsg = $gateway->min_amount > 0 && $discountedPrice < $gateway->min_amount
                ? 'Minimal transaksi untuk ' . $gateway->name . ' adalah ' . rupiah($gateway->min_amount)
                : 'Maksimal transaksi untuk ' . $gateway->name . ' adalah ' . rupiah((int) $gateway->max_amount);

            return response()->json([
                'success' => false,
                'message' => $limitMsg,
            ], 200);
        }

        // Server-authoritative fee & total calculation on discounted subtotal (prevents client fee/total tampering)
        $fee = $gateway->calculateFee($discountedPrice);
        $total = $discountedPrice + $fee;

        if ($request->filled('fee') && (float) $request->input('fee') < 0) {
            return response()->json([
                'success' => false,
                'message' => 'Total not match',
            ], 200);
        }

        if ($request->filled('total') && (int) round((float) $request->input('total')) !== $total) {
            session()->flash('error', 'Gagal membuat pesanan, silakan coba lagi');
            return response()->json([
                'success' => false,
                'message' => 'Total not match',
            ], 200);
        }

        // Validate optional referral code
        $rawReferralCode = $request->exists('referral_code')
            ? trim((string) $request->input('referral_code'))
            : trim((string) $request->cookie(ReferralService::COOKIE_NAME, ''));

        $referrer = null;
        if ($rawReferralCode !== '') {
            $referrer = ReferralService::findReferrerByCode($rawReferralCode);
            if (!$referrer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode referral tidak ditemukan',
                ], 200);
            }
            if (auth()->check() && (int) $referrer->id === (int) auth()->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menggunakan kode referral sendiri',
                ], 200);
            }
        }

        $productName = ($product->service?->name ?? $product->name) . ' - ' . $product->item;
        $invoice = makeInvoice($discountedPrice, $productName);
        $customerName = auth()->check() ? auth()->user()->name : 'GUEST';
        $email = auth()->check() ? auth()->user()->email : $phone . '@c.us';

        /** MODE 1: USER BALANCE PAYMENT (LOGIN ONLY, PIN AUTH, ATOMIC LOCK) */
        if ($gateway->isBalance()) {
            $authUser = auth()->user();
            if (!$authUser || !$authUser->hasPin()) {
                return response()->json([
                    'success' => false,
                    'pin_required' => true,
                    'pin_not_set' => true,
                    'redirect' => url('/dashboard?setup_pin=1'),
                    'message' => 'Anda belum mengatur PIN transaksi. Silakan atur PIN di dashboard terlebih dahulu.',
                ], 200);
            }

            $rateLimitKey = 'balance-pin:' . $authUser->id;
            if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
                $seconds = RateLimiter::availableIn($rateLimitKey);
                return response()->json([
                    'success' => false,
                    'pin_required' => true,
                    'message' => 'Terlalu banyak percobaan PIN salah. Silakan coba lagi dalam ' . $seconds . ' detik.',
                ], 429);
            }

            $inputPin = trim((string) $request->input('pin', ''));
            if (!preg_match('/^\d{6}$/', $inputPin)) {
                return response()->json([
                    'success' => false,
                    'pin_required' => true,
                    'message' => 'Masukkan 6 digit PIN transaksi Anda.',
                ], 200);
            }

            if (!$authUser->verifyPin($inputPin)) {
                RateLimiter::hit($rateLimitKey, 300);
                return response()->json([
                    'success' => false,
                    'pin_required' => true,
                    'message' => 'PIN transaksi salah.',
                ], 200);
            }

            RateLimiter::clear($rateLimitKey);

            $balanceResult = DB::transaction(function () use (
                $invoice,
                $referrer,
                $promo,
                $discountAmount,
                $product,
                $productName,
                $orderData,
                $total,
                $fee,
                $gateway,
                $phone,
                $inputPin
            ) {
                $user = User::where('id', auth()->id())->lockForUpdate()->first();
                if (!$user) {
                    return ['success' => false, 'message' => 'Login required for this payment method', 'status_code' => 200];
                }

                if ($user->level === 'banned') {
                    return ['success' => false, 'message' => 'Akun Anda telah diblokir.', 'status_code' => 403];
                }

                if (!$user->hasPin()) {
                    return [
                        'success' => false,
                        'pin_required' => true,
                        'pin_not_set' => true,
                        'redirect' => url('/dashboard?setup_pin=1'),
                        'message' => 'Anda belum mengatur PIN transaksi. Silakan atur PIN di dashboard terlebih dahulu.',
                        'status_code' => 200,
                    ];
                }

                if (!$user->verifyPin($inputPin)) {
                    return ['success' => false, 'pin_required' => true, 'message' => 'PIN transaksi salah.', 'status_code' => 200];
                }

                if ((int) $user->balance < $total) {
                    return ['success' => false, 'message' => 'Saldo tidak cukup'];
                }

                $appliedPromo = null;
                if ($promo !== null) {
                    $appliedPromo = Promo::where('id', $promo->id)->lockForUpdate()->first();
                    if (!$appliedPromo || !$appliedPromo->isUsable()) {
                        return [
                            'success' => false,
                            'message' => $appliedPromo?->unavailableReason() ?? 'Kode voucher tidak tersedia.',
                        ];
                    }
                    $appliedPromo->used = (int) $appliedPromo->used + 1;
                    $appliedPromo->save();
                }

                $user->balance = (int) $user->balance - $total;
                $user->save();

                $history = new Mutasi();
                $history->user_id = $user->id;
                $history->amount = $total;
                $history->type = Mutasi::TYPE_OUT;
                $history->description = 'Pembelian ' . $productName . ' (#' . $invoice . ')'
                    . ($appliedPromo ? ' [Voucher ' . $appliedPromo->code . ']' : '');
                $history->status = Mutasi::STATUS_SUCCESS;
                $history->save();

                $saveorder = new Orders();
                $saveorder->invoice = $invoice;
                $saveorder->user_id = $user->id;
                $saveorder->referrer_id = $referrer?->id;
                $saveorder->referral_code = $referrer?->referral_code;
                $saveorder->promo_id = $appliedPromo?->id;
                $saveorder->promo_code = $appliedPromo?->code;
                $saveorder->discount_amount = $appliedPromo ? $discountAmount : 0;
                $saveorder->product_id = $product->id;
                $saveorder->quantity = 1;
                $saveorder->data = json_encode($orderData);
                $saveorder->total = $total;
                $saveorder->status = 'completed';
                $saveorder->payment_method = $gateway->code;
                $saveorder->order_status = 'processing';
                $saveorder->phone = $phone;
                $saveorder->reference = 'KEKOWALLET' . $invoice;
                $saveorder->fee = $fee;
                $saveorder->save();

                return ['success' => true];
            });

            if (!$balanceResult['success']) {
                $statusCode = $balanceResult['status_code'] ?? 200;
                unset($balanceResult['status_code']);
                return response()->json($balanceResult, $statusCode);
            }

            OrderProcessed::dispatch($invoice, 'paid');

            return response()->json([
                'success' => true,
                'invoice' => $invoice,
                'payment_mode' => PaymentGateway::MODE_BALANCE,
                'discount' => $discountAmount,
                'total' => $total,
                'data' => $orderData,
            ], 200, [], JSON_PRETTY_PRINT);
        }

        /** MODE 2: MANUAL TRANSFER PAYMENT */
        if ($gateway->isManual()) {
            $reference = 'MANUAL-' . $invoice;

            $manualResult = DB::transaction(function () use (
                $invoice,
                $reference,
                $referrer,
                $promo,
                $discountAmount,
                $product,
                $orderData,
                $total,
                $fee,
                $gateway,
                $phone
            ) {
                $appliedPromo = null;
                if ($promo !== null) {
                    $appliedPromo = Promo::where('id', $promo->id)->lockForUpdate()->first();
                    if (!$appliedPromo || !$appliedPromo->isUsable()) {
                        return [
                            'success' => false,
                            'message' => $appliedPromo?->unavailableReason() ?? 'Kode voucher tidak tersedia.',
                        ];
                    }
                    $appliedPromo->used = (int) $appliedPromo->used + 1;
                    $appliedPromo->save();
                }

                $saveorder = new Orders();
                $saveorder->invoice = $invoice;
                $saveorder->user_id = auth()->check() ? auth()->user()->id : 0;
                $saveorder->referrer_id = $referrer?->id;
                $saveorder->referral_code = $referrer?->referral_code;
                $saveorder->promo_id = $appliedPromo?->id;
                $saveorder->promo_code = $appliedPromo?->code;
                $saveorder->discount_amount = $appliedPromo ? $discountAmount : 0;
                $saveorder->product_id = $product->id;
                $saveorder->quantity = 1;
                $saveorder->data = json_encode($orderData);
                $saveorder->total = $total;
                $saveorder->status = 'pending';
                $saveorder->payment_method = $gateway->code;
                $saveorder->order_status = 'pending';
                $saveorder->phone = $phone;
                $saveorder->reference = $reference;
                $saveorder->fee = $fee;
                $saveorder->save();

                return ['success' => true];
            });

            if (!$manualResult['success']) {
                return response()->json($manualResult, 200);
            }

            return response()->json([
                'success' => true,
                'invoice' => $invoice,
                'payment_mode' => PaymentGateway::MODE_MANUAL,
                'discount' => $discountAmount,
                'data' => [
                    'reference' => $reference,
                    'payment_name' => $gateway->name,
                    'account_number' => $gateway->account_number,
                    'account_name' => $gateway->account_name,
                    'qr_url' => $gateway->resolvedQrImageUrl(),
                    'total' => $total,
                ],
            ], 200, [], JSON_PRETTY_PRINT);
        }

        /** MODE 3: AUTOMATIC PAYMENT (TRIPAY) */
        $reservedPromo = null;
        if ($promo !== null) {
            $reserveResult = DB::transaction(function () use ($promo) {
                $lockedPromo = Promo::where('id', $promo->id)->lockForUpdate()->first();
                if (!$lockedPromo || !$lockedPromo->isUsable()) {
                    return [
                        'success' => false,
                        'message' => $lockedPromo?->unavailableReason() ?? 'Kode voucher tidak tersedia.',
                    ];
                }
                $lockedPromo->used = (int) $lockedPromo->used + 1;
                $lockedPromo->save();

                return ['success' => true, 'promo' => $lockedPromo];
            });

            if (!$reserveResult['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $reserveResult['message'],
                ], 200);
            }

            $reservedPromo = $reserveResult['promo'];
        }

        $params = [
            'method' => $gateway->code,
            'merchant_ref' => $invoice,
            'amount' => $discountedPrice,
            'customer_name' => $customerName,
            'customer_email' => $email,
            'customer_phone' => $phone,
            'expired_time' => (int) strtotime('+2 hour'),
            'callback_url' => url('/api/payment/callback'),
            'return_url' => url('/payment/' . $invoice . '?return=true'),
            'order_items' => [
                [
                    'sku' => '#PID' . $product->id,
                    'name' => $productName . ($reservedPromo ? ' (Voucher ' . $reservedPromo->code . ')' : ''),
                    'price' => $discountedPrice,
                    'quantity' => 1,
                ],
            ],
        ];

        try {
            $dt = json_decode(json_encode(Tripay::createTransaction($params)), true);
        } catch (\Throwable $e) {
            if ($reservedPromo) {
                Promo::releaseQuotaById($reservedPromo->id);
            }
            return response()->json([
                'success' => false,
                'invoice' => $invoice,
                'message' => 'Gagal menghubungi payment gateway TriPay. Silakan coba metode lain.',
            ], 200, [], JSON_PRETTY_PRINT);
        }

        if (is_array($dt) && !empty($dt['success']) && !empty($dt['data']['reference'])) {
            $tripayFee = isset($dt['data']['total_fee']) ? max(0, (int) round((float) $dt['data']['total_fee'])) : $fee;
            $tripayTotal = isset($dt['data']['amount']) ? max($discountedPrice, (int) round((float) $dt['data']['amount'])) : $total;

            $saveorder = new Orders();
            $saveorder->invoice = $invoice;
            $saveorder->user_id = auth()->check() ? auth()->user()->id : 0;
            $saveorder->referrer_id = $referrer?->id;
            $saveorder->referral_code = $referrer?->referral_code;
            $saveorder->promo_id = $reservedPromo?->id;
            $saveorder->promo_code = $reservedPromo?->code;
            $saveorder->discount_amount = $reservedPromo ? $discountAmount : 0;
            $saveorder->product_id = $product->id;
            $saveorder->quantity = 1;
            $saveorder->data = json_encode($orderData);
            $saveorder->total = $tripayTotal;
            $saveorder->status = 'pending';
            $saveorder->payment_method = $gateway->code;
            $saveorder->order_status = 'pending';
            $saveorder->phone = $phone;
            $saveorder->reference = $dt['data']['reference'];
            $saveorder->fee = $tripayFee;
            $saveorder->save();

            return response()->json([
                'success' => true,
                'invoice' => $invoice,
                'payment_mode' => PaymentGateway::MODE_AUTOMATIC,
                'discount' => $discountAmount,
                'data' => $dt['data'],
            ], 200, [], JSON_PRETTY_PRINT);
        }

        if ($reservedPromo) {
            Promo::releaseQuotaById($reservedPromo->id);
        }

        session()->flash('error', 'Server Error');
        return response()->json([
            'success' => false,
            'invoice' => $invoice,
            'message' => is_array($dt) && !empty($dt['message']) ? (string) $dt['message'] : 'Server Error',
            'data' => is_array($dt) ? ($dt['data'] ?? null) : null,
        ], 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * TriPay webhook callback handler with constant-time HMAC signature verification,
     * reference binding, and atomic status transition.
     */
    public function callback(Request $request)
    {
        $privateKey = (string) (config('laravel-tripay.private_key') ?: env('TRIPAY_PRIVATE_KEY', ''));
        if ($privateKey === '') {
            return response()->json(['success' => false, 'message' => 'Payment gateway not configured'], 200, [], JSON_PRETTY_PRINT);
        }

        $callbackSignature = (string) $request->server('HTTP_X_CALLBACK_SIGNATURE', '');
        $json = $request->getContent();
        $signature = hash_hmac('sha256', $json, $privateKey);

        if ($callbackSignature === '' || !hash_equals($signature, $callbackSignature)) {
            return response()->json(['success' => false, 'message' => 'Invalid Signature'], 200, [], JSON_PRETTY_PRINT);
        }

        $data = json_decode($json, true);

        if (JSON_ERROR_NONE !== json_last_error() || !is_array($data)) {
            return response()->json(['success' => false, 'message' => 'Invalid JSON'], 200, [], JSON_PRETTY_PRINT);
        }

        if ((string) $request->server('HTTP_X_CALLBACK_EVENT') !== 'payment_status') {
            return response()->json(['success' => false, 'message' => 'Invalid Event'], 200, [], JSON_PRETTY_PRINT);
        }

        $status = strtoupper((string) ($data['status'] ?? ''));
        $merchantRef = (string) ($data['merchant_ref'] ?? '');
        $callbackRef = (string) ($data['reference'] ?? '');

        if ((int) ($data['is_closed_payment'] ?? 0) === 1) {
            $result = DB::transaction(function () use ($merchantRef, $callbackRef, $status) {
                $order = Orders::where('invoice', $merchantRef)
                    ->where('status', '!=', 'completed')
                    ->lockForUpdate()
                    ->first();

                if (!$order) {
                    return ['success' => false, 'message' => 'Order not found or already paid', 'dispatch' => false];
                }

                // Never allow TriPay webhook to alter manual transfer or balance orders
                if (str_starts_with((string) $order->reference, 'MANUAL-') || str_starts_with((string) $order->reference, 'KEKOWALLET') || str_starts_with((string) $order->reference, 'TDYWALLET')) {
                    return ['success' => false, 'message' => 'Invalid order payment mode for callback', 'dispatch' => false];
                }

                if ($callbackRef === '' || (string) $order->reference !== $callbackRef) {
                    return ['success' => false, 'message' => 'Reference mismatch', 'dispatch' => false];
                }

                if ($status === 'PAID') {
                    $order->status = 'completed';
                    $order->order_status = 'processing';
                    $order->save();
                    return ['success' => true, 'message' => 'Order paid', 'invoice' => $merchantRef, 'dispatch' => true];
                }

                if ($status === 'EXPIRED') {
                    $wasPending = $order->status === 'pending';
                    $order->status = 'cancelled';
                    $order->order_status = 'cancelled';
                    $order->save();
                    if ($wasPending && !empty($order->promo_id)) {
                        $lockedPromo = Promo::where('id', $order->promo_id)->lockForUpdate()->first();
                        if ($lockedPromo && (int) $lockedPromo->used > 0) {
                            $lockedPromo->used = (int) $lockedPromo->used - 1;
                            $lockedPromo->save();
                        }
                    }
                    return ['success' => true, 'message' => 'Order expired', 'invoice' => $merchantRef, 'dispatch' => false];
                }

                if ($status === 'FAILED') {
                    $order->status = 'pending';
                    $order->order_status = 'pending';
                    $order->save();
                    return ['success' => true, 'message' => 'Order failed', 'dispatch' => false];
                }

                return ['success' => false, 'message' => 'Invalid Status', 'dispatch' => false];
            });

            if (!empty($result['dispatch'])) {
                OrderProcessed::dispatch($merchantRef, $status);
            }
            unset($result['dispatch']);

            return response()->json($result, 200, [], JSON_PRETTY_PRINT);
        }

        return response()->json(['success' => false, 'message' => 'Unsupported payment type'], 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * Poll payment status for an order reference (supports manual, balance, and TriPay).
     */
    public function transactionCheck(Request $request)
    {
        $reference = (string) $request->reference;

        if (str_starts_with($reference, 'MANUAL-') || str_starts_with($reference, 'KEKOWALLET') || str_starts_with($reference, 'TDYWALLET')) {
            $order = Orders::where('reference', $reference)->first();
            if (!$order) {
                return response()->json(['success' => false, 'message' => 'Order not found'], 200, [], JSON_PRETTY_PRINT);
            }

            return response()->json([
                'success' => $order->status === 'completed',
                'payment_status' => $order->status,
                'order_status' => $order->order_status,
            ], 200, [], JSON_PRETTY_PRINT);
        }

        try {
            $data = Tripay::transactionDetails($reference);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Unable to check transaction'], 200, [], JSON_PRETTY_PRINT);
        }

        if (!isset($data->data->status) || !isset($data->data->merchant_ref)) {
            return response()->json(['success' => false, 'message' => 'Invalid payment response'], 200, [], JSON_PRETTY_PRINT);
        }

        $status = strtoupper((string) $data->data->status);
        $merchantRef = (string) $data->data->merchant_ref;

        $result = DB::transaction(function () use ($merchantRef, $reference, $status) {
            $order = Orders::where('invoice', $merchantRef)
                ->where('reference', $reference)
                ->where('status', '!=', 'completed')
                ->lockForUpdate()
                ->first();

            if (!$order) {
                return ['success' => false, 'message' => 'Order not found or already paid', 'dispatch' => false];
            }

            if ($status === 'PAID') {
                $order->status = 'completed';
                $order->order_status = 'processing';
                $order->save();
                return ['success' => true, 'message' => 'Order paid', 'dispatch' => true];
            }

            if ($status === 'EXPIRED') {
                $wasPending = $order->status === 'pending';
                $order->status = 'cancelled';
                $order->order_status = 'cancelled';
                $order->save();
                if ($wasPending && !empty($order->promo_id)) {
                    $lockedPromo = Promo::where('id', $order->promo_id)->lockForUpdate()->first();
                    if ($lockedPromo && (int) $lockedPromo->used > 0) {
                        $lockedPromo->used = (int) $lockedPromo->used - 1;
                        $lockedPromo->save();
                    }
                }
                return ['success' => true, 'message' => 'Order expired', 'dispatch' => false];
            }

            if ($status === 'FAILED') {
                $order->status = 'pending';
                $order->order_status = 'pending';
                $order->save();
                return ['success' => true, 'message' => 'Order failed', 'dispatch' => false];
            }

            return ['success' => false, 'message' => 'Invalid Status', 'dispatch' => false];
        });

        if (!empty($result['dispatch'])) {
            OrderProcessed::dispatch($merchantRef, $status);
        }
        unset($result['dispatch']);

        return response()->json($result, 200, [], JSON_PRETTY_PRINT);
    }
}
