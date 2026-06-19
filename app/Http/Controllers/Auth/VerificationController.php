<?php

namespace App\Http\Controllers\Auth;

use App\User;
use App\Models\Affiliate;
use App\Models\Verification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Jobs\SendWelcomeWhatsApp;
use App\Mixins\RegistrationBonus\RegistrationBonusAccounting;

class VerificationController extends Controller
{
    public function index()
    {
        $verificationId = session()->get('verificationId', null);

        if (!empty($verificationId)) {
            $verification = Verification::where('id', $verificationId)
                ->whereNull('verified_at')
                ->where('expired_at', '>', time())
                ->first();

            if (!empty($verification)) {

                $user = User::find($verification->user_id);

                if (!empty($user) and $user->status != User::$active) {
                    $data = [
                        'pageTitle' => trans('auth.email_confirmation'),
                        'username' => !empty($verification->mobile) ? 'mobile' : 'email',
                        'usernameValue' => !empty($verification->mobile) ? $verification->mobile : $verification->email,
                    ];

                    $authTemplate = getThemeAuthenticationPagesStyleName();
                    return view("design_1.web.auth.{$authTemplate}.verification.index", $data);
                }
            }
        }

        return redirect('/login');
    }
    private function sendWhatsAppOTP($targetMobile, $otpCode)
    {
        if (empty($targetMobile)) return;

        try {
            $receiverNumber = str_replace(['+', ' '], '', $targetMobile);
            $messageText = "🔐 *Verification Code* \n\n" .
                        "Hello! Your verification code for *Ezitech LMS* is: *{$otpCode}*\n\n" .
                        "Please enter this code to verify your account and start learning. \n\n" .
                        "Regards,\n*Ezitech Team*";

            \Illuminate\Support\Facades\Http::asForm()->post('https://ezimk.com/api/create-message', [
                'appkey'  => env('WHATSAPP_APP_KEY'),
                'authkey' => env('WHATSAPP_AUTH_KEY'),
                'to'      => $receiverNumber,
                'message' => $messageText,
            ]);
        } catch (\Exception $e) {
            Log::error("WhatsApp OTP Sending Error: " . $e->getMessage());
        }
    }
    public function resendCode()
    {
        $verificationId = session()->get('verificationId', null);

        if (!empty($verificationId)) {
            $verification = Verification::where('id', $verificationId)
                ->whereNull('verified_at')
                ->first();

            if (!empty($verification)) {
                $time = time();
                $newCode = $this->getNewCode();

                // 1. Database update
                $verification->update([
                    'code' => $newCode,
                    'expired_at' => $time + Verification::EXPIRE_TIME,
                ]);

                $user = !empty($verification->user_id) ? User::find($verification->user_id) : null;

                // 2. Manual Email Logic (Updated)
                try {
                    if (!empty($verification->email) || (!empty($user) && !empty($user->email))) {
                        $targetEmail = $verification->email ?? $user->email;
                        $userName = !empty($user) ? $user->full_name : 'User';

                        $emailData = [
                            'user_name' => $userName,
                            'code' => $newCode
                        ];

                        \Illuminate\Support\Facades\Mail::send('emails.verification_code', $emailData, function ($message) use ($targetEmail) {
                            $message->to($targetEmail);
                            $message->subject('New Verification Code - Ezitech LMS');
                        });
                    }
                } catch (\Exception $e) {
                    Log::error("Resend Manual Email Fail: " . $e->getMessage());
                }

                // 3. Standard SMS
                try {
                    if (!empty($verification->mobile)) {
                        $verification->sendSMSCode();
                    } 
                } catch (\Exception $e) {
                    Log::error("Resend SMS Error: " . $e->getMessage());
                }

                // 4. WhatsApp OTP Logic
                try {
                    $targetMobile = !empty($verification->mobile) ? $verification->mobile : ($user->mobile ?? null);
                    
                    if (!empty($targetMobile)) {
                        // Update mobile in verification table if missing
                        if (empty($verification->mobile)) {
                            $verification->update(['mobile' => $targetMobile]);
                        }
                        $this->sendWhatsAppOTP($targetMobile, $newCode);
                    }
                } catch (\Exception $e) {
                    Log::error("Resend WhatsApp OTP Error: " . $e->getMessage());
                }

                return response()->json([
                    'code' => 200,
                    'title' => trans('public.request_success'),
                    'msg' => trans('update.new_verification_code_sent_successfully'),
                ]);
            }
        }

        return response()->json([], 422);
    }

    // public function checkConfirmed($user, $username, $value)
    // {
    //     $disableRegistrationVerificationProcess = getGeneralOptionsSettings('disable_registration_verification_process');

    //     if (!empty($disableRegistrationVerificationProcess)) {
    //         return [
    //             'status' => 'verified'
    //         ];
    //     }

    //     if (!empty($value)) {
    //         $time = time();

    //         // 1. Purani verification check karein
    //         $verification = Verification::where($username, $value)
    //             ->where('expired_at', '>', $time)
    //             ->where(function ($query) {
    //                 $query->whereNotNull('user_id')
    //                     ->orWhereHas('user');
    //             })
    //             ->first();

    //         $data = [];
            
    //         if (!empty($verification)) {
    //             if (!empty($verification->verified_at)) {
    //                 return ['status' => 'verified'];
    //             } else {
    //                 $data['created_at'] = $time;
    //                 $data['expired_at'] = $time + Verification::EXPIRE_TIME;
    //                 $data['code'] = ($time > $verification->expired_at) ? $this->getNewCode() : $verification->code;
    //             }
    //         } else {
    //             // Naya data create ho raha hai
    //             $data[$username] = $value;
    //             $data['code'] = $this->getNewCode();
    //             $data['user_id'] = !empty($user) ? $user->id : (auth()->check() ? auth()->id() : null);
    //             $data['created_at'] = $time;
    //             $data['expired_at'] = $time + Verification::EXPIRE_TIME;

    //             /** * FIX: Agar username 'email' hai, to 'mobile' column ko khali na choren.
    //              * User object se mobile number nikal kar database mein save karein.
    //              */
    //             if ($username == 'email' && !empty($user) && !empty($user->mobile)) {
    //                 $data['mobile'] = $user->mobile;
    //             }
    //         }

    //         $data['verified_at'] = null;

    //         // 2. Database Update or Create
    //         $verification = Verification::updateOrCreate([$username => $value], $data);

    //         session()->put('verificationId', $verification->id);

    //         // 3. Email/SMS/WhatsApp Sending (Try-Catch blocks for safety)
            
    //         // Standard Email Code
    //         try {
    //             if ($username == 'email' || !empty($user->email)) {
    //                 $verification->sendEmailCode();
    //             }
    //         } catch (\Exception $e) {
    //             Log::error("Email Code Error: " . $e->getMessage());
    //         }

    //         // Standard SMS (LMS default)
    //         try {
    //             if ($username == 'mobile') {
    //                 $verification->sendSMSCode();
    //             }
    //         } catch (\Exception $e) {
    //             Log::error("SMS Code Error: " . $e->getMessage());
    //         }

    //         // Custom WhatsApp OTP (Jo humne set kiya hai)
    //         try {
    //             // Target number dhoondein: chahe register mobile se ho ya email se, number user profile se mil jaye
    //             $targetMobile = ($username == 'mobile') ? $value : ($user->mobile ?? null);
                
    //             if (!empty($targetMobile)) {
    //                 $this->sendWhatsAppOTP($targetMobile, $verification->code);
    //             }
    //         } catch (\Exception $e) {
    //             Log::error("WhatsApp Sending Failed: " . $e->getMessage());
    //         }

    //         return [
    //             'status' => 'send'
    //         ];
    //     }

    //     abort(404);
    // }


    // VerificationController.php (Updated Code Segment)

    public function checkConfirmed($user, $username, $value)
    {
        $disableRegistrationVerificationProcess = getGeneralOptionsSettings('disable_registration_verification_process');
        if (!empty($disableRegistrationVerificationProcess)) {
            return ['status' => 'verified'];
        }

        if (!empty($value)) {
            $time = time();
            $data = [
                'code' => $this->getNewCode(),
                'user_id' => $user->id ?? null,
                'created_at' => $time,
                'expired_at' => $time + Verification::EXPIRE_TIME,
                'verified_at' => null,
                $username => $value, // Email ya Mobile save karega
            ];

            // AGAR user email se register kar raha hai, to mobile number User model se uthayein
            if ($username == 'email' && !empty($user->mobile)) {
                $data['mobile'] = $user->mobile;
            }

            $verification = Verification::updateOrCreate([$username => $value], $data);
            session()->put('verificationId', $verification->id);

            try {
                if ($username == 'email' || !empty($user->email)) {
                    $emailData = [
                        'user_name' => $user->full_name,
                        'code' => $verification->code
                    ];

                    \Illuminate\Support\Facades\Mail::send('emails.verification_code', $emailData, function ($message) use ($user) {
                        $message->to($user->email);
                        $message->subject('Verification Code - Ezitech LMS');
                    });
                }
            } catch (\Exception $e) { 
                \Illuminate\Support\Facades\Log::error("Manual Email Fail: " . $e->getMessage()); 
            }

            try {
                if ($username == 'mobile') {
                    $verification->sendSMSCode();
                }
            } catch (\Exception $e) { \Illuminate\Support\Facades\Log::error("SMS Fail: " . $e->getMessage()); }

            try {
                $targetMobile = !empty($verification->mobile) ? $verification->mobile : ($user->mobile ?? null);
                if (!empty($targetMobile)) {
                    $this->sendWhatsAppOTP($targetMobile, $verification->code);
                }
            } catch (\Exception $e) { \Illuminate\Support\Facades\Log::error("WhatsApp Fail: " . $e->getMessage()); }

            return ['status' => 'send'];
        }
        abort(404);
    }

    public function confirmCode(Request $request)
    {
        $username = $request->get('username');
        $usernameValue = $request->get('usernameValue');
        $time = time();

        $code = $request->get('code');

        if (is_array($code)) {
            $code = array_filter($code, function ($value) {
                return $value !== null;
            });
        }

        if (empty($code) or count($code) != 5) {
            return back()->withErrors([
                'code' => trans('update.verification_code_required'),
            ]);
        }

        $code = implode('', $code);

        $verification = Verification::where($username, $usernameValue)
            ->whereNull('verified_at')
            ->where('code', $code)
            ->first();

        if (empty($verification)) {
            return back()->withErrors([
                'code' => trans('update.verification_code_is_invalid'),
            ]);
        }

        if ($verification->expired_at < time()) {
            return back()->withErrors([
                'code' => trans('update.verification_code_is_expired'),
            ]);
        }

        $verification->update([
            'verified_at' => $time,
            'expired_at' => $time + 50,
        ]);

        $authUser = auth()->check() ? auth()->user() : null;
        $referralCode = session()->get('referralCode', null);

        if (empty($authUser)) {
            $authUser = User::where($username, $usernameValue)
                ->first();

            $loginController = new LoginController();

            if (!empty($authUser)) {
                if (Auth::loginUsingId($authUser->id)) {

                    try {
                        
                        if (!empty($authUser->mobile)) {
                            $lmsName = "Ezitech LMS";
                            $loginLink = url('/login');
                            $receiverNumber = str_replace(['+', ' '], '', $authUser->mobile);
                            $role = $authUser->role_name; 
                            $messageTemplate = "";

                            if ($role == 'user') { 
                                $name = $authUser->full_name;
                                $messageTemplate = "*Hello {$name},*\n\nWelcome to *{$lmsName}*! 🎓\n\nYour account is now verified. You can now log in to explore courses.\n\n👉 *Login:* {$loginLink}\n\nRegards,\n*{$lmsName} Team*";
                            } elseif ($role == 'teacher' || $role == 'instructor') {
                                $name = $authUser->full_name;
                                $lmsName = "Ezitech LMS";

                                $instructorsSettings = getRegistrationBonusSettings('instructors'); 
                               
                                $coursesCount = $instructorsSettings['courses_count'] ?? '0';
                                $liveCapacity = $instructorsSettings['courses_capacity'] ?? '0';
                                $meetingCount = $instructorsSettings['meeting_count'] ?? '0';
                                $productCount = $instructorsSettings['product_count'] ?? '0';
                                $eventsCount = $instructorsSettings['events_count'] ?? 'Unlimited';
                                $meetingPackages = $instructorsSettings['meeting_packages_count'] ?? 'Unlimited';

                                $planFeatures = "✅ Course Limit: {$coursesCount}\n" .
                                                "✅ Live Participants: {$liveCapacity}\n" .
                                                "✅ Meeting Slots: {$meetingCount}\n" .
                                                "✅ Products: {$productCount}\n" .
                                                "✅ Events: {$eventsCount}\n" .
                                                "✅ Meeting Packages: {$meetingPackages}";

                                $messageTemplate = "*Hello Instructor {$name},*\n\n" .
                                    "Welcome to *{$lmsName}*! 👨‍🏫\n\n" .
                                    "Your account is verified. You can now access your panel to create courses.\n\n" .
                                    "📦 *Your Default Instructor Package:*\n" .
                                    "Price: *Free*\n\n" .
                                    "*Limits & Features:*\n{$planFeatures}\n\n" .
                                    "To increase these limits, you can upgrade your plan anytime from your dashboard.\n\n" .
                                    "👉 *Instructor Panel:* " . url('/panel') . "\n\n" .
                                    "Regards,\n*{$lmsName} Team*";

                            } elseif ($role == 'organization' || $role == 'organizations') {
                                $name = $authUser->full_name;
                                $messageTemplate = "*Hello {$name},*\n\nWelcome to *{$lmsName}*! 🏢\n\nYour Organization account is verified. Manage your team from the dashboard.\n\n👉 *Dashboard:* " . url('/panel') . "\n\nRegards,\n*{$lmsName} Team*";
                            }

                           if (!empty($messageTemplate)) {
                                SendWelcomeWhatsApp::dispatch($receiverNumber, $messageTemplate)
                                    ->delay(now()->addMinutes(1)); 
                            }
                        }
                    } catch (\Exception $e) {
                        Log::error("Verification Welcome WhatsApp Error: " . $e->getMessage());
                    }
                    // --- WhatsApp End ---

                    if (!empty($referralCode)) {
                        Affiliate::storeReferral($authUser, $referralCode);
                    }

                    $enableRegistrationBonus = false;
                    $registrationBonusAmount = null;
                    $registrationBonusSettings = getRegistrationBonusSettings();
                    if (!empty($registrationBonusSettings['status']) and !empty($registrationBonusSettings['registration_bonus_amount'])) {
                        $enableRegistrationBonus = true;
                        $registrationBonusAmount = $registrationBonusSettings['registration_bonus_amount'];
                    }

                    $authUser->update([
                        'enable_registration_bonus' => $enableRegistrationBonus,
                        'registration_bonus_amount' => $registrationBonusAmount,
                    ]);

                    $registrationBonusAccounting = new RegistrationBonusAccounting();
                    $registrationBonusAccounting->storeRegistrationBonusInstantly($authUser);

                    return $loginController->afterLogged($request, true);
                }
            }

            return $loginController->sendFailedLoginResponse($request);
        }
    }

    private function getNewCode()
    {
        return rand(10000, 99999);
    }
}
