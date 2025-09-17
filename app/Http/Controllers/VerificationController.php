<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class VerificationController extends Controller
{
    public function sendVerificationCode(User $user)
    {
        $code = rand(100000, 999999); // 6-digit OTP
        $user->verification_code = $code;
        $user->code_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::raw("Your verification code is: {$code}. It expires in 10 minutes.", function ($message) use ($user) {
            $message->to($user->email)
                    ->subject("Verify your email");
        });
    }

    public function verify(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code'  => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['status' => false, 'message' => 'User not found'], 404);
        }

        if ($user->verification_code !== $request->code) {
            return response()->json(['status' => false, 'message' => 'Invalid code'], 400);
        }

        if ($user->code_expires_at->isPast()) {
            return response()->json(['status' => false, 'message' => 'Code expired'], 400);
        }

        $user->email_verified_at = now();
        $user->verification_code = null;
        $user->code_expires_at = null;
        $user->save();

        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Email verified successfully',
            'data' => $user,
            'token' => $token
        ]);
    }
}
