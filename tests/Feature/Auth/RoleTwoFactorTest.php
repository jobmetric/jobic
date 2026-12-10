<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\RoleTwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use JobMetric\Rolix\Models\Role;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

final class RoleTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_rolix_memberships_do_not_require_two_factor(): void
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'type' => 'system', 'name' => 'Temporary role', 'is_super' => false,
        ]);
        $user->assignRole($role, attributes: ['expired_at' => now()->addMinute()]);
        $policy = app(RoleTwoFactor::class);
        $policy->set($role->id, true);
        $this->assertTrue($policy->required($user));

        $this->travel(2)->minutes();
        $this->assertFalse($policy->required($user));
    }

    public function test_a_protected_role_requires_enrollment_and_verified_session_proof(): void
    {
        $user = User::factory()->create(['password' => 'example-password']);
        $this->actingAs($user);
        $role = Role::query()->where('type', 'system')->where('is_super', true)->firstOrFail();
        $policy = app(RoleTwoFactor::class);
        $policy->set($role->id, true);

        $dashboard = route('admin.dashboard');
        $security = route('admin.account.security.edit');
        $this->get($dashboard)->assertRedirect($security);
        $this->getJson($dashboard)->assertForbidden();
        $this->get($security)->assertOk()->assertSee(__('two-factor.policy_enroll'));
        $factor = new Google2FA;
        $update = route('admin.account.security.two-factor');
        $this->postJson($update, ['action' => 'setup', 'current_password' => 'example-password'])->assertOk();
        $otp = $factor->getCurrentOtp($user->fresh()->two_factor_pending_secret);
        $this->postJson($update, ['action' => 'enable', 'current_password' => 'example-password', 'code' => $otp])
            ->assertOk()->assertSessionHas('auth.verified_factor');
        $this->actingAs($user->fresh())->get($dashboard)->assertOk();
        $this->postJson($update, ['action' => 'disable', 'current_password' => 'example-password', 'code' => $otp])
            ->assertUnprocessable();
        session()->forget('auth.verified_factor');
        $this->get($dashboard)->assertRedirect($security);
        $this->get($security)->assertOk()->assertSee(__('two-factor.policy_sign_in_again'));
    }
}
