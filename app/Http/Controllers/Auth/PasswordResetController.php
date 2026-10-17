<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Mail\PasswordResetLink;
use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

// "Forgot password?" on the login page. Tokens live in the password_resets table; only a hash is
// stored, so a leaked database row cannot be used as a reset link.
class PasswordResetController extends Controller
{
    const LINK_MINUTES = 60;

    // Same answer whether or not the email exists, so the form can't be used to find staff emails.
    const SENT_MESSAGE = 'If that email belongs to an active staff account, a reset link has been sent. It expires in 60 minutes.';

    public function showRequest()
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:100']]);
        DB::table('password_resets')->where('expires_at', '<', now())->delete();

        $user = AdminUser::where('email', $request->input('email'))
            ->whereIn('role', ['admin', 'collector'])
            ->where('status', 'active')
            ->first();

        if ($user) {
            $token = Str::random(64);
            DB::table('password_resets')->where('user_id', $user->id)->delete();
            DB::table('password_resets')->insert([
                'user_id'    => $user->id,
                'token'      => hash('sha256', $token),
                'created_at' => now(),
                'expires_at' => now()->addMinutes(self::LINK_MINUTES),
            ]);

            // Sent even when the Settings "Email Notifications" switch is off: this is account access, not a notice.
            try {
                // Built from APP_URL, not the request: a forged Host header must not turn this into a link to another site.
                $link = rtrim((string) config('app.url'), '/') . route('password.reset', $token, false);
                Mail::to($user->email)->send(new PasswordResetLink($user->full_name, $link, self::LINK_MINUTES));
            } catch (\Throwable $e) {
                Log::error('Password reset email failed: ' . $e->getMessage());
            }

            AuditHelper::log('Password Reset Requested', 'Users', "Reset link sent to {$user->username}.", $user->id);
        }

        return redirect()->route('password.request')->with('status', self::SENT_MESSAGE);
    }

    public function showReset(string $token)
    {
        $user = $this->userForToken($token);
        if (!$user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'This reset link is invalid or has expired. Please request a new one.']);
        }

        return view('auth.reset-password', ['token' => $token, 'username' => $user->username]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token'    => ['required', 'string'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::defaults()],
        ], ['password.confirmed' => 'The two passwords do not match.']);

        $user = $this->userForToken($request->input('token'));
        if (!$user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'This reset link is invalid or has expired. Please request a new one.']);
        }

        $user->update(['password' => Hash::make($request->input('password'))]);
        DB::table('password_resets')->where('user_id', $user->id)->delete();

        AuditHelper::log('Password Reset', 'Users', "{$user->username} set a new password using a reset link.", $user->id);

        return redirect()->route('login')->with('status', 'Your password has been changed. You can now sign in.');
    }

    private function userForToken(string $token): ?AdminUser
    {
        $row = DB::table('password_resets')
            ->where('token', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();

        return $row
            ? AdminUser::where('id', $row->user_id)->where('status', 'active')->first()
            : null;
    }
}
