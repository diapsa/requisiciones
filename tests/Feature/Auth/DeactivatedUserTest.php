<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class DeactivatedUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_deactivated_user_cannot_sign_in(): void
    {
        $user = User::factory()->deactivated()->create();

        $this->signIn($user)->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_reactivated_user_can_sign_in_again(): void
    {
        $user = User::factory()->deactivated()->create();
        $user->forceFill(['deactivated_at' => null])->save();

        $this->signIn($user)->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivating_a_user_ends_their_open_session(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);
        $this->assertAuthenticatedAs($user);

        $this->deactivate($user);

        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_the_remember_me_cookie_of_a_deactivated_user_does_not_sign_them_in(): void
    {
        $user = User::factory()->create();
        $cookieName = Auth::guard('web')->getRecallerName();
        $cookie = $this->signIn($user, ['remember' => 'on'])->getCookie($cookieName);
        $this->assertNotNull($cookie);

        $this->deactivate($user);
        $this->flushSession();

        $this->withCookie($cookieName, (string) $cookie->getValue())
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_a_user_deactivated_during_the_two_factor_challenge_gets_no_access(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->signIn($user)->assertRedirect(route('two-factor.login'));

        $this->deactivate($user);
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);
        Auth::forgetGuards();

        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_a_deactivated_user_gets_no_password_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->deactivated()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertNothingSent();
    }

    public function test_a_deactivated_user_cannot_use_a_password_reset_link_sent_before(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $passwordBefore = $user->password;

        $this->deactivate($user);

        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('email');
        $this->assertSame($passwordBefore, $user->refresh()->password);
    }

    /**
     * @param  array<string, string>  $extra
     * @return TestResponse<Response>
     */
    private function signIn(User $user, array $extra = []): TestResponse
    {
        return $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', ...$extra]);
    }

    /**
     * The guard keeps the user in memory between the requests of a test, so it has to read them again.
     */
    private function deactivate(User $user): void
    {
        $user->forceFill(['deactivated_at' => now()])->save();

        Auth::forgetGuards();
    }
}
