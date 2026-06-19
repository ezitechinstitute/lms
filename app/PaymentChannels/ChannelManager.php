<?php
namespace App\PaymentChannels;

use App\Models\Order;
use App\Models\PaymentChannel;

class ChannelManager
{
    /**
     * @param PaymentChannel $paymentChannel
     * @return IChannel
     */
    public static function makeChannel(PaymentChannel $paymentChannel){
        $className = "App\\PaymentChannels\\Drivers\\{$paymentChannel->class_name}\\Channel";
        if (!class_exists($className)) {
            $manualPath = app_path("PaymentChannels/Drivers/{$paymentChannel->class_name}/Channel.php");
            if (file_exists($manualPath)) {
                require_once($manualPath);
            }
        }
        return new $className($paymentChannel);
    }

    /**
     * @param Order $order
     * @return string
     */
    public static function makeCallbackUrl(Order $order)
    {
        return "";
    }
}
