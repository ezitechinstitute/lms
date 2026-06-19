<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cookie;
use App\Mixins\Financial\MultiCurrency;

class SetCurrencyController extends Controller
{
    public function setCurrency(Request $request)
    {
        $this->validate($request, [
            'currency' => 'required'
        ]);

        $currency = $request->get('currency');

        $multiCurrency = new MultiCurrency();
        $currencies = $multiCurrency->getCurrencies();
        $signs = $currencies->pluck('currency')->toArray();

        if (in_array($currency, $signs)) {
            if (auth()->check()) {
                $user = auth()->user();
                $user->update([
                    'currency' => $currency
                ]);
            } else {
                Cookie::queue('user_currency', $currency, 30 * 24 * 60);
            }
        }

        $previousUrl = $request->get('previous_url');

        if (!empty($previousUrl)) {
            return redirect($previousUrl);
        }

        return redirect()->back();
    }

//     public function setCurrency(Request $request)
// {
//     $currencyCode = $request->get('currency');

//     // Hum ne API wala code yahan se hata diya hai taake manual rate overwrite na ho

//     if (auth()->check()) {
//         auth()->user()->update(['currency' => $currencyCode]);
//     } else {
//         Cookie::queue('user_currency', $currencyCode, 30 * 24 * 60);
//     }

//     $previousUrl = $request->get('previous_url');
//     return !empty($previousUrl) ? redirect($previousUrl) : redirect()->back();
// }
}
