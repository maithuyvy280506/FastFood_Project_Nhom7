<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_gmail_receives_a_code_that_can_reset_the_password_once(): void
    {
        Mail::fake();
        $user = $this->createCustomer();

        $this->post(route('password.otp'), ['email' => strtoupper($user->email)])
            ->assertRedirect(route('login', ['mode' => 'forgot']));
        $this->get(route('login', ['mode' => 'forgot']))->assertOk()->assertSee('name="otp"', false);
        Mail::assertSent(PasswordResetOtp::class, fn (PasswordResetOtp $mail): bool => $mail->hasTo($user->email));
        $mail = Mail::sent(PasswordResetOtp::class)->sole();
        $mail->assertSeeInText($mail->otp);

        $data = [
            'otp' => $mail->otp === '000000' ? '000001' : '000000',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];
        $this->post(route('password.update'), $data)->assertSessionHasErrorsIn('passwordReset', ['otp']);
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        $data['otp'] = $mail->otp;
        $this->post(route('password.update'), $data)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));

        $this->withSession(['password_reset_email' => $user->email])
            ->post(route('password.update'), $data)
            ->assertSessionHasErrorsIn('passwordReset', ['otp']);
    }

    public function test_expired_code_does_not_change_the_password(): void
    {
        Mail::fake();
        $user = $this->createCustomer();
        $this->post(route('password.otp'), ['email' => $user->email]);
        $otp = Mail::sent(PasswordResetOtp::class)->sole()->otp;

        $this->travel(10)->minutes();
        $this->post(route('password.update'), [
            'otp' => $otp,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrorsIn('passwordReset', ['otp']);
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_cannot_be_changed_without_requesting_an_otp(): void
    {
        $user = $this->createCustomer();

        $this->post(route('password.update'), [
            'email' => $user->email,
            'otp' => '123456',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrorsIn('passwordReset', ['email']);
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_non_gmail_address_is_rejected_and_unknown_gmail_does_not_receive_mail(): void
    {
        Mail::fake();

        $this->post(route('password.otp'), ['email' => 'customer@example.com'])
            ->assertSessionHasErrorsIn('passwordReset', ['email']);
        $this->post(route('password.otp'), ['email' => 'unknown@gmail.com'])
            ->assertSessionHas('password_reset_status');

        Mail::assertNothingSent();
    }

    public function test_repeated_sends_and_wrong_guesses_are_limited(): void
    {
        Mail::fake();
        $user = $this->createCustomer();
        $email = ['email' => $user->email];
        $this->post(route('password.otp'), $email);
        $this->post(route('password.otp'), $email)->assertSessionHasErrorsIn('passwordReset', ['email']);
        $otp = Mail::sent(PasswordResetOtp::class)->sole()->otp;
        $data = [
            'otp' => $otp === '000000' ? '000001' : '000000',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.update'), $data)->assertSessionHasErrorsIn('passwordReset', ['otp']);
        }

        $data['otp'] = $otp;
        $this->post(route('password.update'), $data)->assertSessionHasErrorsIn('passwordReset', [
            'otp' => 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau 10 phút.',
        ]);
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    private function createCustomer(): User
    {
        return User::query()->create([
            'name' => 'Customer',
            'email' => 'customer@gmail.com',
            'password' => 'old-password',
        ]);
    }
}
