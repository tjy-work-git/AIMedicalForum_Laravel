<?php

namespace App\Http\Controllers;

use App\Mail\MailerController;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function get_login(Request $request)
    {
        if (Auth::check()) {
            return redirect()->intended('/');
        }

        return Inertia::render('User/Login')->with('showHeader', false);
    }

    public function get_register(Request $request)
    {
        if (Auth::check()) {
            return redirect()->intended('/');
        }

        return Inertia::render('User/Register')->with('showHeader', false);
    }

    public function get_forgot_password(Request $request)
    {
        if (Auth::check()) {
            return redirect()->intended('/');
        }

        return Inertia::render('User/ForgotPassword')->with('showHeader', false);
    }

    public function get_reset_password(Request $request)
    {
        if (Auth::check() || session('auth_session.request') !== 'forgot-password') {
            return redirect()->intended('/');
        }

        return Inertia::render('User/ResetPassword')->with('showHeader', false);
    }

    public function get_two_factor_auth(Request $request)
    {
        if (Auth::check() || session('auth_session.request') !== 'login') {
            return redirect()->intended('/');
        }

        return Inertia::render('User/TwoFactorAuth')->with('showHeader', false);
    }

    public function login(Request $request)
    {
        // Validate the input: will throw error if fails so no need return
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Find the user first and only get the user's email, auth, and is_suspended status
        $user = Users::where('email', $credentials['email'])
            ->select('user_id', 'username', 'email', 'password', 'enabled_auth', 'is_suspended')
            ->first();

        // Return error if already suspended by admins
        if ($user->is_suspended) {
            return redirect()
                ->back()
                ->with('error', 'Your account has been suspended.');
        }

        // If user enabled authentication, generate an OTP and send to email.
        if ($user->enabled_auth) {
            // Check password; bypass Auth::attempt()
            if (!Hash::check($credentials['password'], $user->password)) {
                return redirect()
                    ->back()
                    ->with('error', 'Your password is incorrect. Please try again.');
            }

            // Build an data array
            $data = [
                'user_id' => $user->user_id,
                'username' => $user->username,
                'email' => $user->email,
                'request' => 'login',
                'remember' => $request->boolean('remember'),
            ];

            session()->put('auth_session', $data);
            return $this->generate_otp();
        } else {
            if (Auth::attempt($credentials, $request->boolean('remember'))) {
                $request->session()->regenerate();

                // Send an email for login notification
                $mail_data = [
                    'username' => $user->username,
                    'type' => 'Login',
                ];
                Mail::to($user->email)->send(new MailerController($mail_data));

                return redirect()->intended('/')->with('success', 'Welcome, ' . Auth::user()->username . '!');
            }
        }
    }

    public function login_auth(Request $request)
    {
        // Validate the input
        $otp = $request->validate([
            'otp' => ['required', 'size:6'],
        ]);

        $cached_otp = Cache::get('login_otp_uid_' . session('auth_session.user_id'));

        if ($otp['otp'] !== $cached_otp) {
            return redirect()
                ->back()
                ->with('error', 'Your OTP code is incorrect. Please try again.');
        }

        $user = Users::find(session('auth_session.user_id') ?? null);

        Auth::login($user, session('auth_session.remember') ?? false);

        // Clears cache and login session
        Cache::forget('login_otp_uid_' . session('auth_session.user_id'));
        $request->session()->put('auth_session', null);
        $request->session()->regenerate();

        // Send an email for login notification
        $mail_data = [
            'username' => session('auth_session.username'),
            'type' => 'Login',
        ];

        Mail::to($user->email)->send(new MailerController($mail_data));
        return redirect()->intended('/')->with('success', 'Welcome, ' . Auth::user()->username . '!');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been logged out.');
    }

    public function register(Request $request)
    {
        // Define rules and message
        $rules = [
            'username' => ['required', 'string'],
            'gender' => ['required', 'in:Male,Female'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->whereNull('deleted_at'),],
            'password' => ['required', 'min:8'],
            'c_password' => ['required', 'same:password'],
        ];

        $messages = [
            'username.required' => 'Username is a required field.',
            'gender.required' => 'Gender is a required field.',
            'email.required' => 'Email is a required field.',
            'email.email' => 'Email is invalid.',
            'email.unique' => 'Email already exists.',
            'password.required' => 'Password is a required field.',
            'password.min' => 'Password must be at least 8 characters.',
            'c_password.required' => 'Confirm password is a required field.',
            'c_password.same' => 'Password does not match with confirm password.',
        ];

        // Validate the input
        $validator = $request->validate($rules, $messages);

        // Create a new user
        $user = Users::create([
            'username' => $validator['username'],
            'gender' => $validator['gender'],
            'email' => $validator['email'],
            'password' => Hash::make($validator['password']),
        ]);

        // Send an email : Registration notification
        $mail_data = [
            'type' => 'Registration',
        ];
        Mail::to($user->email)->send(new MailerController($mail_data));

        return redirect('/user/login')->with('success', 'Account created successfully!');
    }

    public function request_reset_password(Request $request)
    {
        $rules = [
            'email' => ['required', 'email', Rule::exists('users', 'email')->whereNull('deleted_at')],
        ];

        $messages = [
            'email.required' => 'Email is a required field.',
            'email.email' => 'Email is invalid.',
            'email.exists' => 'Email does not exist.',
        ];

        $request->validate($rules, $messages);

        $user = Users::where('email', $request['email'])
            ->select('user_id', 'username', 'email')
            ->first();

        $data = [
            'user_id' => $user->user_id,
            'username' => $user->username,
            'email' => $user->email,
            'request' => 'forgot-password',
        ];

        session()->put('auth_session', $data);
        return $this->generate_otp();
    }

    public function reset_password(Request $request)
    {
        $rules = [
            'password' => ['required', 'min:8'],
            'password_c' => ['required', 'same:password'],
        ];

        $messages = [
            'password.required' => 'Password is a required field.',
            'password.min' => 'Password must be at least 8 characters.',
            'password_c.required' => 'Confirm password is a required field.',
            'password_c.same' => 'Password does not match with confirm password.',
        ];

        $request->validate($rules, $messages);

        // Validate the OTP
        $otp = $request->validate([
            'otp' => ['required', 'size:6'],
        ]);

        $cached_otp = Cache::get('password_otp_uid_' . session('auth_session.user_id'));

        if ($otp['otp'] !== $cached_otp) {
            return redirect()
                ->back()
                ->with('error', 'Your OTP code is incorrect. Please try again.');
        }

        $user = Users::find(session('auth_session.user_id'));

        $user->password = Hash::make($request['password']);
        $user->save();

        // Clear the session
        session()->put('auth_session', null);
        return redirect()->intended('user/login')->with('success', 'Your password has been reset successfully.');
    }

    public function request_otp(Request $request)
    {
        $this->generate_otp();
        return redirect()->back()->with('success', 'A new OTP has been sent to your email.');
    }

    private function generate_otp()
    {
        $code = strval(rand(100000, 1000000));
        $user_id = session('auth_session.user_id') ?? null;
        $username = session('auth_session.username') ?? null;
        $action = session('auth_session.request') ?? null;
        $email = session('auth_session.email') ?? null;

        // Stores in a temporary cache
        switch ($action) {
            case 'login':
                if (session('auth_session')) {
                    request()->session()->regenerate();
                }
                Cache::put('login_otp_uid_' . $user_id, $code, now()->addMinutes(5));
                break;
            case 'forgot-password':
                if (session('auth_session')) {
                    request()->session()->regenerate();
                }
                Cache::put('password_otp_uid_' . $user_id, $code, now()->addMinutes(5));
                break;
            default:
                return redirect()->back()->with('error', 'Invalid action detected.');
        }

        $mail_data = [
            'username' => $username,
            'code' => $code,
        ];

        switch ($action) {
            case 'login':
                $mail_data['type'] = 'Login_Auth';
                break;
            case 'forgot-password':
                $mail_data['type'] = 'Forgot_Password';
                break;
            default:
                return redirect()->back()->with('error', 'Invalid action detected.');
        }

        Mail::to($email)->send(new MailerController($mail_data));

        switch ($action) {
            case 'login':
                return redirect('/user/login/auth');
            case 'forgot-password':
                return redirect('/user/reset-password');
            default:
                return redirect()->back()->with('error', 'Invalid action detected.');
        }
    }
}
