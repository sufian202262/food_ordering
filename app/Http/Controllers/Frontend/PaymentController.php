<?php

namespace App\Http\Controllers\Frontend;

use App\Events\OrderPaymentUpdateEvent;
use App\Events\OrderPlacedNotificationEvent;
use App\Events\RTOrderPlacedNotificationEvent;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Facades\Http;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;
use Razorpay\Api\Api as RazorpayApi ;


class PaymentController extends Controller
{
    function index(): View
    {
        if (!session()->has('delivery_fee') || !session()->has('address')) {
            throw ValidationException::withMessages(['Something went wrong']);
        }

        $subtotal = cartTotal();
        $delivery = session()->get('delivery_fee') ?? 0;
        $discount = session()->get('coupon')['discount'] ?? 0;
        $grandTotal = grandCartTotal($delivery);
        return view('frontend.pages.payment', compact(
            'subtotal',
            'delivery',
            'discount',
            'grandTotal'
        ));
    }

    function paymentSuccess() : View {
        return view('frontend.pages.payment-success');
    }

    function paymentCancel() : View {
        return view('frontend.pages.payment-cancel');
    }

    function makePayment(Request $request, OrderService $orderService)
    {
        $request->validate([
            'payment_gateway' => ['required', 'string', 'in:paypal,stripe,razorpay,bkash,bank,nagad,sslcommerz']
        ]);

        /** Create Order */
        if ($orderService->createOrder()) {
            // redirect user to the payment host
            switch ($request->payment_gateway) {
                case 'paypal':
                    return response(['redirect_url' => route('paypal.payment')]);
                    break;

                case 'stripe':
                    return response(['redirect_url' => route('stripe.payment')]);
                    break;

                case 'razorpay':
                    return response(['redirect_url' => route('razorpay-redirect')]);
                    break;

                case 'bkash':
                    return response(['redirect_url' => route('bkash.redirect')]);
                    break;

                case 'bank':
                    return response(['redirect_url' => route('bank.redirect')]);
                    break;

                case 'nagad':
                    return response(['redirect_url' => route('nagad.redirect')]);
                    break;

                case 'sslcommerz':
                    return response(['redirect_url' => route('sslcommerz.payment')]);
                    break;

                default:
                    break;
            }
        }
    }


    /** Paypal Payment  */
    function setPaypalConfig(): array
    {
        $config = [
            'mode'    => config('gatewaySettings.paypal_account_mode'), // Can only be 'sandbox' Or 'live'. If empty or invalid, 'live' will be used.
            'sandbox' => [
                'client_id'         => config('gatewaySettings.paypal_api_key'),
                'client_secret'     => config('gatewaySettings.paypal_secret_key'),
                'app_id'            => 'APP-80W284485P519543T',
            ],
            'live' => [
                'client_id'         => config('gatewaySettings.paypal_api_key'),
                'client_secret'     => config('gatewaySettings.paypal_secret_key'),
                'app_id'            => config('gatewaySettings.paypal_app_id'),
            ],

            'payment_action' => 'Sale', // Can only be 'Sale', 'Authorization' or 'Order'
            'currency'       => config('gatewaySettings.paypal_currency'),
            'notify_url'     => env('PAYPAL_NOTIFY_URL', ''), // Change this accordingly for your application.
            'locale'         => 'en_US', // force gateway language  i.e. it_IT, es_ES, en_US ... (for express checkout only)
            'validate_ssl'   => true, // Validate SSL when creating api client.
        ];

        return $config;
    }

    function payWithPaypal()
    {
        $config = $this->setPaypalConfig();
        $provider = new PayPalClient($config);
        $provider->getAccessToken();

        /** calculate payable amount */
        $grandTotal = session()->get('grand_total');
        $payableAmount = round($grandTotal * config('gatewaySettings.paypal_rate'));

        $response = $provider->createOrder([
            'intent' => "CAPTURE",
            'application_context' => [
                'return_url' => route('paypal.success'),
                'cancel_url' => route('paypal.cancel')
            ],
            'purchase_units' => [
                [
                    'amount' => [
                        'currency_code' => config('gatewaySettings.paypal_currency'),
                        'value' => $payableAmount
                    ]
                ]
            ]
        ]);

        if(isset($response['id']) && $response['id'] != NULL){
            foreach($response['links'] as $link){
                if($link['rel'] === 'approve'){
                    return redirect()->away($link['href']);
                }
            }
        }else {
            return redirect()->route('payment.cancel')->withErrors(['error' => $response['error']['message']]);
        }
    }

    function paypalSuccess(Request $request, OrderService $orderService)
    {
        $config = $this->setPaypalConfig();
        $provider = new PayPalClient($config);
        $provider->getAccessToken();

        $response = $provider->capturePaymentOrder($request->token);


        if(isset($response['status']) && $response['status'] === 'COMPLETED'){

            $orderId = session()->get('order_id');

            $capture = $response['purchase_units'][0]['payments']['captures'][0];
            $paymentInfo = [
                'transaction_id' => $capture['id'],
                'currency' => $capture['amount']['currency_code'],
                'status' => 'completed'
            ];

            OrderPaymentUpdateEvent::dispatch($orderId, $paymentInfo, 'PayPal');
            OrderPlacedNotificationEvent::dispatch($orderId);
            try { RTOrderPlacedNotificationEvent::dispatch(Order::find($orderId)); } catch (\Throwable $e) { \Log::error('Broadcast failed', ['gateway' => 'PayPal', 'order_id' => $orderId, 'error' => $e->getMessage()]); }

            /** Clear session data */
            session()->put('recent_order_id', $orderId);
            $orderService->clearSession();

            return redirect()->route('payment.success');
        }else {
            $this->transactionFailUpdateStatus('PayPal');
            return redirect()->route('payment.cancel')->withErrors(['error' => $response['error']['message']]);
        }
    }

    function paypalCancel()
    {
        $this->transactionFailUpdateStatus('PayPal');
        return redirect()->route('payment.cancel');
    }

    /** Stripe Payment */

    function payWithStripe() {
        Stripe::setApiKey(config('gatewaySettings.stripe_secret_key'));

        /** calculate payable amount */
        $grandTotal = session()->get('grand_total');
        $payableAmount = round($grandTotal * config('gatewaySettings.stripe_rate')) * 100;

        $response = StripeSession::create([
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => config('gatewaySettings.stripe_currency'),
                        'product_data' => [
                            'name' => 'Product'
                        ],
                        'unit_amount' => $payableAmount
                    ],
                    'quantity' => 1
                ]
            ],
            'mode' => 'payment',
            'success_url' => route('stripe.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('stripe.cancel')
        ]);

        return redirect()->away($response->url);
    }

    function stripeSuccess(Request $request, OrderService $orderService) {
        $sessionId = $request->session_id;
        Stripe::setApiKey(config('gatewaySettings.stripe_secret_key'));

        $response = StripeSession::retrieve($sessionId);

        if($response->payment_status === 'paid') {

            $orderId = session()->get('order_id');
            $paymentInfo = [
                'transaction_id' => $response->payment_intent,
                'currency' => $response->currency,
                'status' => 'completed'
            ];

            OrderPaymentUpdateEvent::dispatch($orderId, $paymentInfo, 'Stripe');
            OrderPlacedNotificationEvent::dispatch($orderId);
            try { RTOrderPlacedNotificationEvent::dispatch(Order::find($orderId)); } catch (\Throwable $e) { \Log::error('Broadcast failed', ['gateway' => 'Stripe', 'order_id' => $orderId, 'error' => $e->getMessage()]); }


            /** Clear session data */
            session()->put('recent_order_id', $orderId);
            $orderService->clearSession();

            return redirect()->route('payment.success');
        }else {
            $this->transactionFailUpdateStatus('Stripe');
            return redirect()->route('payment.cancel');
        }
    }

    function stripeCancel() {
        $this->transactionFailUpdateStatus('Stripe');
        return redirect()->route('payment.cancel');
    }

    function razorpayRedirect() {
        return view('frontend.pages.razorpay-redirect');
    }

    function payWithRazorpay(Request $request, OrderService $orderService) {
        $api = new RazorpayApi(
            config('gatewaySettings.razorpay_api_key'),
            config('gatewaySettings.razorpay_secret_key'),
        );

        if($request->has('razorpay_payment_id') && $request->filled('razorpay_payment_id')){
            $grandTotal = session()->get('grand_total');
            $payableAmount = ($grandTotal * config('gatewaySettings.razorpay_rate')) * 100;

            try{
                $response = $api->payment
                    ->fetch($request->razorpay_payment_id)
                    ->capture(['amount' => $payableAmount]);
            }catch(\Exception $e) {
                logger($e);
                $this->transactionFailUpdateStatus('Razorpay');
                return redirect()->route('payment.cancel')->withErrors($e->getMessage());
            }

            if($response['status'] === 'captured'){

                $orderId = session()->get('order_id');
                $paymentInfo = [
                    'transaction_id' => $response->id,
                    'currency' => config('settings.site_default_currency'),
                    'status' => 'completed'
                ];

                OrderPaymentUpdateEvent::dispatch($orderId, $paymentInfo, 'Razorpay');
                OrderPlacedNotificationEvent::dispatch($orderId);
                try { RTOrderPlacedNotificationEvent::dispatch(Order::find($orderId)); } catch (\Throwable $e) { \Log::error('Broadcast failed', ['gateway' => 'Razorpay', 'order_id' => $orderId, 'error' => $e->getMessage()]); }


                /** Clear session data */
                session()->put('recent_order_id', $orderId);
                $orderService->clearSession();

                return redirect()->route('payment.success');
            }else {
                $this->transactionFailUpdateStatus('Razorpay');
                return redirect()->route('payment.cancel')->withErrors($e->getMessage());
            }
        }
    }


    function transactionFailUpdateStatus($gatewayName) : void {
        $orderId = session()->get('order_id');
        $paymentInfo = [
            'transaction_id' => '',
            'currency' => '',
            'status' => 'Failed'
        ];

        OrderPaymentUpdateEvent::dispatch($orderId, $paymentInfo, $gatewayName);
    }

    /** bKash manual payment submission */
    function bkashRedirect() : View {
        if (!session()->has('order_id')) {
            return view('frontend.pages.payment-cancel');
        }
        return view('frontend.pages.bkash');
    }

    function bkashSubmit(Request $request, OrderService $orderService) {
        $request->validate([
            'bkash_number' => ['required', 'string'],
            'trx_id' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1']
        ]);

        $orderId = session()->get('order_id');
        if (!$orderId) {
            return redirect()->route('payment.cancel')->withErrors(['error' => 'Order session expired. Please try again.']);
        }
        $paymentInfo = [
            'transaction_id' => $request->trx_id,
            'currency' => 'BDT',
            'amount' => (float) $request->amount,
            'status' => 'pending'
        ];

        OrderPaymentUpdateEvent::dispatch($orderId, $paymentInfo, 'bKash');
        OrderPlacedNotificationEvent::dispatch($orderId);
        try { RTOrderPlacedNotificationEvent::dispatch(Order::find($orderId)); } catch (\Throwable $e) { \Log::error('Broadcast failed', ['gateway' => 'bKash', 'order_id' => $orderId, 'error' => $e->getMessage()]); }

        session()->put('recent_order_id', $orderId);
        $orderService->clearSession();

        return redirect()->route('payment.success')->with('message', 'Your bKash payment is pending verification.');
    }

    /** Bank transfer manual payment submission */
    function bankRedirect() : View {
        if (!session()->has('order_id')) {
            return view('frontend.pages.payment-cancel');
        }
        return view('frontend.pages.bank-transfer');
    }

    function bankSubmit(Request $request, OrderService $orderService) {
        $request->validate([
            'account_name' => ['required', 'string'],
            'account_number' => ['required', 'string'],
            'trx_ref' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1']
        ]);

        $orderId = session()->get('order_id');
        if (!$orderId) {
            return redirect()->route('payment.cancel')->withErrors(['error' => 'Order session expired. Please try again.']);
        }
        $paymentInfo = [
            'transaction_id' => $request->trx_ref,
            'currency' => 'BDT',
            'amount' => (float) $request->amount,
            'status' => 'pending'
        ];

        OrderPaymentUpdateEvent::dispatch($orderId, $paymentInfo, 'Bank Transfer');
        OrderPlacedNotificationEvent::dispatch($orderId);
        try { RTOrderPlacedNotificationEvent::dispatch(Order::find($orderId)); } catch (\Throwable $e) { \Log::error('Broadcast failed', ['gateway' => 'Bank', 'order_id' => $orderId, 'error' => $e->getMessage()]); }

        session()->put('recent_order_id', $orderId);
        $orderService->clearSession();

        return redirect()->route('payment.success')->with('message', 'Your bank transfer is pending verification.');
    }

    /** Nagad manual payment submission */
    function nagadRedirect() : View {
        if (!session()->has('order_id')) {
            return view('frontend.pages.payment-cancel');
        }
        return view('frontend.pages.nagad');
    }

    function nagadSubmit(Request $request, OrderService $orderService) {
        $request->validate([
            'nagad_number' => ['required', 'string'],
            'trx_id' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1']
        ]);

        $orderId = session()->get('order_id');
        if (!$orderId) {
            return redirect()->route('payment.cancel')->withErrors(['error' => 'Order session expired. Please try again.']);
        }
        $paymentInfo = [
            'transaction_id' => $request->trx_id,
            'currency' => 'BDT',
            'amount' => (float) $request->amount,
            'status' => 'pending'
        ];

        OrderPaymentUpdateEvent::dispatch($orderId, $paymentInfo, 'Nagad');
        OrderPlacedNotificationEvent::dispatch($orderId);
        try { RTOrderPlacedNotificationEvent::dispatch(Order::find($orderId)); } catch (\Throwable $e) { \Log::error('Broadcast failed', ['gateway' => 'Nagad', 'order_id' => $orderId, 'error' => $e->getMessage()]); }

        session()->put('recent_order_id', $orderId);
        $orderService->clearSession();

        return redirect()->route('payment.success')->with('message', 'Your Nagad payment is pending verification.');
    }

    /** SSLCommerz Integration */
    function sslcommerzPayment() {
        $storeId = config('gatewaySettings.sslcz_store_id');
        $storePass = config('gatewaySettings.sslcz_store_passwd');
        $mode = config('gatewaySettings.sslcz_mode', 'sandbox');
        $base = $mode === 'live' ? 'https://securepay.sslcommerz.com' : 'https://sandbox.sslcommerz.com';

        $amount = session()->get('grand_total');
        $orderId = session()->get('order_id');

        if (!$storeId || !$storePass || !$amount || !$orderId) {
            return redirect()->route('payment.cancel')->withErrors(['error' => 'SSLCommerz configuration or order session missing.']);
        }

        $payload = [
            'store_id' => $storeId,
            'store_passwd' => $storePass,
            'total_amount' => round($amount, 2),
            'currency' => 'BDT',
            'tran_id' => 'ORD-' . $orderId,
            'success_url' => route('sslcommerz.success'),
            'fail_url' => route('sslcommerz.fail'),
            'cancel_url' => route('sslcommerz.cancel'),
            'ipn_url' => route('sslcommerz.ipn'),
            'product_category' => 'Food',
            'product_name' => 'Order #' . $orderId,
            'product_profile' => 'general',
            'cus_name' => auth()->user()->name ?? 'Customer',
            'cus_email' => auth()->user()->email ?? 'customer@example.com',
            'cus_add1' => session()->get('address') ?? 'Address',
            'cus_city' => 'Dhaka',
            'cus_postcode' => '1200',
            'cus_country' => 'Bangladesh',
            'cus_phone' => auth()->user()->phone ?? '01700000000',
            'shipping_method' => 'NO',
            'ship_name' => auth()->user()->name ?? 'Customer',
            'ship_add1' => session()->get('address') ?? 'Address',
            'ship_city' => 'Dhaka',
            'ship_country' => 'Bangladesh',
        ];

        $response = Http::asForm()->post($base . '/gwprocess/v4/api.php', $payload)->json();

        if (!empty($response['GatewayPageURL'])) {
            return redirect()->away($response['GatewayPageURL']);
        }

        return redirect()->route('payment.cancel')->withErrors(['error' => $response['failedreason'] ?? 'Unable to initiate SSLCommerz payment.']);
    }

    function sslcommerzSuccess(Request $request, OrderService $orderService)
    {
        $storeId = config('gatewaySettings.sslcz_store_id');
        $storePass = config('gatewaySettings.sslcz_store_passwd');
        $mode = config('gatewaySettings.sslcz_mode', 'sandbox');
        $base = $mode === 'live' ? 'https://securepay.sslcommerz.com' : 'https://sandbox.sslcommerz.com';

        $valId = $request->input('val_id');

        if (!$valId) {
            $this->transactionFailUpdateStatus('SSLCommerz');
            return redirect()->route('payment.cancel');
        }

        $params = [
            'val_id' => $valId,
            'store_id' => $storeId,
            'store_passwd' => $storePass,
            'format' => 'json'
        ];

        $validate = Http::get($base . '/validator/api/validationserverAPI.php', $params)->json();

        if (!empty($validate['status']) && in_array($validate['status'], ['VALID', 'VALIDATED'])) {
            $orderId = session()->get('order_id');
            $paymentInfo = [
                'transaction_id' => $validate['tran_id'] ?? ($request->input('tran_id') ?? ''),
                'currency' => $validate['currency'] ?? 'BDT',
                'status' => 'completed'
            ];

            OrderPaymentUpdateEvent::dispatch($orderId, $paymentInfo, 'SSLCommerz');
            OrderPlacedNotificationEvent::dispatch($orderId);
            try { RTOrderPlacedNotificationEvent::dispatch(Order::find($orderId)); } catch (\Throwable $e) { \Log::error('Broadcast failed', ['gateway' => 'SSLCommerz', 'order_id' => $orderId, 'error' => $e->getMessage()]); }

            session()->put('recent_order_id', $orderId);
            $orderService->clearSession();
            return redirect()->route('payment.success');
        }

        $this->transactionFailUpdateStatus('SSLCommerz');
        return redirect()->route('payment.cancel')->withErrors(['error' => 'Payment validation failed.']);
    }

    function sslcommerzFail() { $this->transactionFailUpdateStatus('SSLCommerz'); return redirect()->route('payment.cancel'); }
    function sslcommerzCancel() { $this->transactionFailUpdateStatus('SSLCommerz'); return redirect()->route('payment.cancel'); }
    function sslcommerzIpn() { return response()->json(['ok' => true]); }

}
