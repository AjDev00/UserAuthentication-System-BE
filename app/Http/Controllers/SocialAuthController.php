<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    use HasApiTokens, HasFactory, Notifiable; 

    //redirect user to github
    public function redirectToGithub(){
        return Socialite::driver('github')->redirect();
    }

    //handle callback to the frontend.
    public function handleGithubCallback(){
    
        DB::transaction(function () {
            
            $githubUser = Socialite::driver('github')->user();

            //grab the user's email
            $existingUser = User::where('email', $githubUser->email)->first();
            
            // Check if email exists with a different provider
            if ($existingUser && $existingUser->provider !== 'github') {
                return response()->json([
                    'status'  => false,
                    'message' => "This email is already registered using {$existingUser->provider}. 
                                Please login with {$existingUser->provider} instead."
                ], 409); // 409 Conflict
            }
    
            //find or create local user in the DB.
            $user = User::updateOrCreate(
                [
                    'provider'    => 'github',
                    'provider_id' => $githubUser->id,
                ],
                [
                    'email' => $githubUser->email ?? "github_{$githubUser->id}@example.com",
                    'name'  => $githubUser->name ?? $githubUser->nickname,
                ]
            );

            // Mark email as verified if not already
            if ($user->email_verified_at === null) {
                
                $user->email_verified_at = now();
                $user->save();
            }
    
            Auth::login($user); //login user.
    
            //issue sanctum token for login user.
            $token = $user->createToken('api_token')->plainTextToken;
            
            //return success message.
            return response()->json([
                'status' => true,
                'message' => 'Callback successfully',
                'data' => $user,
                'token' => $token
            ]);
        });
    }

    //redirect user to github
    public function redirectToGoogle(){
        return Socialite::driver('google')->redirect();
    }

    //handle callback to the frontend.
    public function handleGoogleCallback(){
    
        DB::transaction(function () {
            
            $googleUser = Socialite::driver('google')->user();

            // Check if email exists with a different provider
            $existingUser = User::where('email', $googleUser->email)->first();

            if ($existingUser && $existingUser->provider !== 'google') {
                return response()->json([
                    'status'  => false,
                    'message' => "This email is already registered using {$existingUser->provider}. 
                                Please login with {$existingUser->provider} instead."
                ], 409); // 409 Conflict
            }
    
            //find or create local user in the DB.
            $user = User::updateOrCreate(
                [
                    'provider'    => 'google',
                    'provider_id' => $googleUser->id,
                ],
                [
                    'email' => $googleUser->email ?? "google_{$googleUser->id}@example.com",
                    'name'  => $googleUser->name ?? $googleUser->nickname,
                ]
            );

            // Mark email as verified if not already
            if ($user->email_verified_at === null) {
                
                $user->email_verified_at = now();
                $user->save();
            }
    
            Auth::login($user); //login user.
    
            //issue sanctum token for login user.
            $token = $user->createToken('api_token')->plainTextToken;
            
            //return success message.
            return response()->json([
                'status' => true,
                'message' => 'Callback successfully',
                'data' => $user,
                'token' => $token
            ]);
        });
    }
}
