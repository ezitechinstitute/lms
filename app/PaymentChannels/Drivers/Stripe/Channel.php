<?php

namespace App\PaymentChannels\Drivers\Stripe;

use App\Models\Order;
use App\Models\PaymentChannel;
use App\PaymentChannels\BasePaymentChannel;
use App\PaymentChannels\IChannel;
use Illuminate\Http\Request;
use Stripe\Checkout\Session;
use Stripe\Stripe;

class Channel extends BasePaymentChannel implements IChannel
{
    protected $currency;
    protected $test_mode;
    protected $api_key;
    protected $api_secret;
    protected $order_session_key;


    protected array $credentialItems = [
        'api_key',
        'api_secret',
    ];

    /**
     * Channel constructor.
     * @param PaymentChannel $paymentChannel
     */
    public function __construct(PaymentChannel $paymentChannel)
    {
        $this->currency = currency();
        $this->order_session_key = 'strip.payments.order_id';
        $this->setCredentialItems($paymentChannel);
    }

    
    public function paymentRequest(Order $order)
    {
        $price = $this->makeAmountByCurrency($order->total_amount, $this->currency);
        $generalSettings = getGeneralSettings();
        $currency = currency();

        Stripe::setApiKey(config('services.stripe.secret') ?? env('STRIPE_SECRET'));

        $checkout = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount_decimal' => $price * 100, 
                    'product_data' => [
                        'name' => $generalSettings['site_name'] . ' payment',
                    ],
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => $this->makeCallbackUrl('success'),
            'cancel_url' => $this->makeCallbackUrl('cancel'),
        ]);

        session()->put($this->order_session_key, $order->id);

        $publishableKey = config('services.stripe.key') ?? env('STRIPE_KEY');

        $Html = '<script src="https://js.stripe.com/v3/"></script>';
        $Html .= '<script type="text/javascript">let stripe = Stripe("' . $publishableKey . '");';
        $Html .= 'stripe.redirectToCheckout({ sessionId: "' . $checkout->id . '" }); </script>';

        echo $Html;
    }
//  public function paymentRequest(Order $order)
    // {
    //     $price = $this->makeAmountByCurrency($order->total_amount, $this->currency);
    //     $generalSettings = getGeneralSettings();
    //     $currency = currency();

    //      Stripe::setApiKey($this->api_secret);
        

    //     $checkout = Session::create([
    //         'payment_method_types' => ['card'],
    //         'line_items' => [[
    //             'price_data' => [
    //                 'currency' => $currency,
    //                 'unit_amount_decimal' => $price * 100,
    //                 'product_data' => [
    //                     'name' => $generalSettings['site_name'] . ' payment',
    //                 ],
    //             ],
    //             'quantity' => 1,
    //         ]],
    //         'mode' => 'payment',
    //         'success_url' => $this->makeCallbackUrl('success'),
    //         'cancel_url' => $this->makeCallbackUrl('cancel'),
    //     ]);

    //     /*$order->update([
    //         'reference_id' => $checkout->id,
    //     ]);*/

    //     session()->put($this->order_session_key, $order->id);

    //     $Html = '<script src="https://js.stripe.com/v3/"></script>';
    //     $Html .= '<script type="text/javascript">let stripe = Stripe("' . $this->api_key . '");';
    //     $Html .= 'stripe.redirectToCheckout({ sessionId: "' . $checkout->id . '" }); </script>';

    //     echo $Html;
    // }
    // public function paymentRequest(Order $order)
    // {
    //     $generalSettings = getGeneralSettings();
    //     $currency = strtolower(currency()); 

    //     \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));

    //     $pkrAmount = $order->total_amount; 
    //     $finalAmountInCents = 0;

    //     if ($currency == 'pkr') {
    //         try {
    //             $response = file_get_contents("https://open.er-api.com/v6/latest/USD");
    //             $data = json_decode($response);
                
    //             $currentRate = $data->rates->PKR; 

    //             $usdAmount = $pkrAmount / $currentRate;
                
    //             $finalAmountInCents = (int)(round($usdAmount, 2) * 100);
    //             $stripeCurrency = 'usd';
                
    //             $description = "Order #{$order->id} - Exact PKR " . number_format($pkrAmount);
    //         } catch (\Exception $e) {
    //             return back()->with('msg', 'Rate fetch error: ' . $e->getMessage());
    //         }
    //     } else {
    //         $finalAmountInCents = (int)(round($order->total_amount, 2) * 100);
    //         $stripeCurrency = $currency;
    //     }

    //     $checkout = \Stripe\Checkout\Session::create([
    //         'payment_method_types' => ['card'],
    //         'line_items' => [[
    //             'price_data' => [
    //                 'currency' => $stripeCurrency,
    //                 'unit_amount' => $finalAmountInCents,
    //                 'product_data' => [
    //                     'name' => ($generalSettings['site_name'] ?? 'EZILMS') . " Payment",
    //                     'description' => $description ?? "Order #{$order->id}",
    //                 ],
    //             ],
    //             'quantity' => 1,
    //         ]],
    //         'mode' => 'payment',
    //         'success_url' => $this->makeCallbackUrl('success'),
    //         'cancel_url' => $this->makeCallbackUrl('cancel'),
    //     ]);

    //     $order->update(['reference_id' => $checkout->id]);
    //     session()->put($this->order_session_key, $order->id);

    //     $publishableKey = env('STRIPE_KEY');

    //     $Html = '<script src="https://js.stripe.com/v3/"></script>';
    //     $Html .= '<script type="text/javascript">
    //                 let stripe = Stripe("' . $publishableKey . '");
    //                 stripe.redirectToCheckout({ sessionId: "' . $checkout->id . '" });
    //             </script>';

    //     echo $Html;
    // }
    // public function paymentRequest(Order $order)
    // {
    //     $generalSettings = getGeneralSettings();
    //     Stripe::setApiKey($this->api_secret);

    //     $response = file_get_contents("https://open.er-api.com/v6/latest/USD");
    //     $data = json_decode($response);

    //     if (!isset($data->rates->PKR)) {
    //         throw new \Exception("Currency conversion failed. Please check your internet connection.");
    //     }

    //     $rate = $data->rates->PKR; 

    //     $pkrAmount = $order->total_amount;
    //     $usdAmount = $pkrAmount / $rate;

    //     $checkout = \Stripe\Checkout\Session::create([
    //         'payment_method_types' => ['card'],
    //         'line_items' => [[
    //             'price_data' => [
    //                 'currency' => 'usd',
    //                 'unit_amount' => (int)(round($usdAmount, 2) * 100),
    //                 'product_data' => [
    //                     'name' => ($generalSettings['site_name'] ?? 'Platform') . " - Order #{$order->id}",
    //                     'description' => "Original: PKR " . number_format($pkrAmount) . " (Rate: 1 USD = " . $rate . " PKR)",
    //                 ],
    //             ],
    //             'quantity' => 1,
    //         ]],
    //         'mode' => 'payment',
    //         'success_url' => $this->makeCallbackUrl('success'),
    //         'cancel_url' => $this->makeCallbackUrl('cancel'),
    //     ]);

    //     // 4. Update Reference
    //     $order->update(['reference_id' => $checkout->id]);
    //     session()->put($this->order_session_key, $order->id);

    //     $Html = '<script src="https://js.stripe.com/v3/"></script>';
    //     $Html .= '<script type="text/javascript">let stripe = Stripe("' . $this->api_key . '");';
    //     $Html .= 'stripe.redirectToCheckout({ sessionId: "' . $checkout->id . '" }); </script>';

    //     echo $Html;
    // }

    private function makeCallbackUrl($status)
    {
        return url("/payments/verify/Stripe?status=$status&session_id={CHECKOUT_SESSION_ID}");
    }

    public function verify(Request $request)
    {
        $data = $request->all();
        $status = $data['status'];

        $order_id = session()->get($this->order_session_key, null);
        session()->forget($this->order_session_key);

        $user = auth()->user();

        $order = Order::where('id', $order_id)
            ->where('user_id', $user->id)
            ->first();

        if ($status == 'success' and !empty($request->session_id) and !empty($order)) {
            Stripe::setApiKey($this->api_secret);

            $session = Session::retrieve($request->session_id);

            if (!empty($session) and $session->payment_status == 'paid') {
                $order->update([
                    'status' => Order::$paying
                ]);

                return $order;
            }
        }

        // is fail

        if (!empty($order)) {
            $order->update(['status' => Order::$fail]);
        }

        return $order;
    }
}
