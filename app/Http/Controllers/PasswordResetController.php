<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    private const OTP_LIFETIME_MINUTES = 10;

    public function sendOtp(Request $request): RedirectResponse
    {
        $input = $request->input('email');
        $email = is_string($input) ? strtolower(trim($input)) : '';
        $formRedirect = redirect()->route('login', [
            'mode' => 'forgot',
            'change_email' => $email !== $request->session()->get('password_reset_email') ? 1 : null,
        ]);
        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email', 'max:255', 'regex:/@gmail\.com\z/'],
        ], [
            'email' => 'Vui lòng nhập địa chỉ Gmail hợp lệ.',
        ]);

        if ($validator->fails()) {
            return $formRedirect->withErrors($validator, 'passwordReset')->withInput(['email' => $email]);
        }

        if (config('mail.default') === 'log') {
            return $formRedirect->withErrors(['email' => 'Chưa thể gửi mã OTP. Vui lòng liên hệ cửa hàng.'], 'passwordReset')
                ->withInput(['email' => $email]);
        }

        $emailKey = hash('sha256', $email);
        if (RateLimiter::hit('password-otp-send:'.$emailKey, 60) > 1) {
            return $formRedirect->withErrors(['email' => 'Vui lòng đợi 60 giây trước khi yêu cầu mã mới.'], 'passwordReset')
                ->withInput(['email' => $email]);
        }

        $request->session()->put('password_reset_email', $email);
        $user = $this->findActiveUser($email);

        if ($user) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $otpHash = Hash::make($otp);
            DB::table('password_reset_otps')->upsert([
                'id_user' => $user->id_user,
                'otp_hash' => $otpHash,
                'expires_at' => now()->addMinutes(self::OTP_LIFETIME_MINUTES),
            ], ['id_user'], ['otp_hash', 'expires_at']);

            try {
                Mail::to($user->email)->send(new PasswordResetOtp($otp, self::OTP_LIFETIME_MINUTES));
            } catch (TransportExceptionInterface $exception) {
                DB::table('password_reset_otps')->where('id_user', $user->id_user)
                    ->where('otp_hash', $otpHash)->delete();
                report($exception);
            }
        }

        return redirect()->route('login', ['mode' => 'forgot'])
            ->with('password_reset_status', 'Nếu Gmail đã đăng ký, hệ thống sẽ gửi mã OTP. Mã có hiệu lực trong 10 phút.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $redirect = redirect()->route('login', ['mode' => 'forgot']);
        $email = $request->session()->get('password_reset_email');

        if (! is_string($email)) {
            return $redirect->withErrors(['email' => 'Vui lòng yêu cầu mã OTP trước.'], 'passwordReset');
        }

        $validator = Validator::make($request->only('otp', 'password', 'password_confirmation'), [
            'otp' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ], [
            'otp' => 'Vui lòng nhập mã OTP gồm 6 chữ số.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.regex' => 'Mật khẩu mới chứa ký tự không hợp lệ hoặc vượt quá độ dài cho phép.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
        ]);

        if ($validator->fails()) {
            return $redirect->withErrors($validator, 'passwordReset');
        }

        $attemptKey = 'password-otp-verify:'.hash('sha256', $email);
        if (RateLimiter::hit($attemptKey, self::OTP_LIFETIME_MINUTES * 60) > 5) {
            return $redirect->withErrors(['otp' => 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau 10 phút.'], 'passwordReset');
        }

        $validated = $validator->validated();
        $changed = DB::transaction(function () use ($email, $validated): bool {
            $user = $this->findActiveUser($email);
            if (! $user) {
                return false;
            }

            $challenge = DB::table('password_reset_otps')->where('id_user', $user->id_user);
            $record = (clone $challenge)->where('expires_at', '>', now())->lockForUpdate()->first();
            if (! $record || ! Hash::check($validated['otp'], $record->otp_hash)) {
                return false;
            }

            $claimed = $challenge->where('otp_hash', $record->otp_hash)->where('expires_at', '>', now())->delete();
            if ($claimed !== 1) {
                return false;
            }

            $user->password = $validated['password'];
            $user->saveOrFail();

            return true;
        }, 3);

        if (! $changed) {
            return $redirect->withErrors(['otp' => 'Mã OTP không đúng hoặc đã hết hạn.'], 'passwordReset');
        }

        RateLimiter::clear($attemptKey);
        $request->session()->forget('password_reset_email');

        return redirect()->route('login')->with('success', 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập.');
    }

    private function findActiveUser(string $email): ?User
    {
        return User::query()->whereRaw('LOWER(email) = ?', [$email])->where('status', 1)->first();
    }
}
