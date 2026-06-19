<?php

namespace App\PaymentChannels\Drivers\OfflinePayment;

use App\Models\Order;
use App\Models\PaymentChannel;
use App\PaymentChannels\IChannel;
use Illuminate\Http\Request;

class Channel implements IChannel
{
    protected $paymentChannel;

    /**
     * Requirement 1: Constructor (IChannel mang raha hai)
     */
    public function __construct(PaymentChannel $paymentChannel)
    {
        $this->paymentChannel = $paymentChannel;
    }

    /**
     * Requirement 2: Payment Request
     */
    public function paymentRequest(Order $order)
    {
        // Kabhi kabhi session ya cache ki wajah se header break hota hai
        // Hum redirect()->to() use karenge jo zyada stable hai
        return redirect()->to('/panel/financial/offline-payments');
    }

    /**
     * Requirement 3: Verify (Yahan Request $request argument hona lazmi hai)
     */
    public function verify(Request $request)
    {
        // Offline payment foran verify nahi hoti
        return null; 
    }

    /**
     * Requirement 4: Credential Items (Array return karna lazmi hai)
     */
    public function getCredentialItems(): array
    {
        return [
            'bank_name' => 'Bank Name',
            'account_number' => 'Account Number',
            'account_name' => 'Account Name',
        ];
    }
}