<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const CURRENT = 'Current-Fixture!9';

    private User $owner;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'name' => 'Fixture Owner',
            'username' => 'fixture_owner',
            'password' => Hash::make(self::CURRENT),
            'role' => 'owner',
            'is_active' => 1,
        ]);

        $this->kasir = User::factory()->create([
            'name' => 'Fixture Kasir',
            'username' => 'fixture_kasir',
            'password' => Hash::make(self::CURRENT),
            'role' => 'kasir',
            'is_active' => 1,
        ]);
    }

    public function test_owner_can_reset_staff_password_without_old_password(): void
    {
        $this->actingAs($this->owner);

        $response = $this->postJson("/api/roles/{$this->kasir->id}/reset-password", [
            'password' => 'ResetByOwner!42',
            'password_confirmation' => 'ResetByOwner!42',
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertTrue(Hash::check('ResetByOwner!42', $this->kasir->fresh()->password));

        // Password lama tidak berlaku, password baru bisa dipakai login.
        $this->post('/logout');
        $this->post('/login', ['username' => 'fixture_kasir', 'password' => self::CURRENT])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/login', ['username' => 'fixture_kasir', 'password' => 'ResetByOwner!42'])
            ->assertRedirect(route('pos.index'));
        $this->assertAuthenticatedAs($this->kasir->fresh());
    }

    public function test_reset_password_rejects_non_owner_roles(): void
    {
        foreach (['kasir', 'gudang', 'pembeli'] as $index => $role) {
            $actor = $role === 'kasir' ? $this->kasir : User::factory()->create([
                'username' => 'actor_' . $role,
                'password' => Hash::make(self::CURRENT),
                'role' => $role,
                'is_active' => 1,
            ]);

            $this->actingAs($actor)
                ->postJson("/api/roles/{$this->kasir->id}/reset-password", [
                    'password' => 'ShouldNotApply!42',
                    'password_confirmation' => 'ShouldNotApply!42',
                ])
                ->assertStatus(403)
                ->assertJson(['success' => false]);
        }

        $this->assertTrue(Hash::check(self::CURRENT, $this->kasir->fresh()->password));
    }

    public function test_reset_password_requires_matching_confirmation_and_policy_compliant_password(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/api/roles/{$this->kasir->id}/reset-password", [
            'password' => 'MismatchPass!42',
            'password_confirmation' => 'DifferentPass!42',
        ])->assertStatus(422);

        $this->postJson("/api/roles/{$this->kasir->id}/reset-password", [
            'password' => 'short1',
            'password_confirmation' => 'short1',
        ])->assertStatus(422);

        $this->postJson("/api/roles/{$this->kasir->id}/reset-password", [
            'password' => 'onlyletters',
            'password_confirmation' => 'onlyletters',
        ])->assertStatus(422);

        $this->assertTrue(Hash::check(self::CURRENT, $this->kasir->fresh()->password));
    }

    public function test_owner_cannot_use_reset_endpoint_on_own_account(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/api/roles/{$this->owner->id}/reset-password", [
            'password' => 'SelfReset!42',
            'password_confirmation' => 'SelfReset!42',
        ])->assertStatus(400)->assertJson(['success' => false]);

        $this->assertTrue(Hash::check(self::CURRENT, $this->owner->fresh()->password));
    }

    public function test_reset_password_returns_404_for_unknown_account(): void
    {
        $this->actingAs($this->owner);

        $this->postJson('/api/roles/99999/reset-password', [
            'password' => 'UnknownUser!42',
            'password_confirmation' => 'UnknownUser!42',
        ])->assertStatus(404);
    }

    public function test_owner_reset_link_is_rendered_only_for_other_accounts(): void
    {
        $this->actingAs($this->owner);

        $response = $this->get('/roles');
        $response->assertStatus(200);

        $response->assertSee("resetBtn-{$this->kasir->id}", false);
        $response->assertDontSee("resetBtn-{$this->owner->id}", false);
        $response->assertSee('>Akun Anda<', false);
    }

    public function test_any_role_can_open_change_password_page(): void
    {
        foreach (['owner', 'kasir', 'gudang', 'pembeli'] as $role) {
            $user = $role === 'owner'
                ? $this->owner
                : ($role === 'kasir' ? $this->kasir : User::factory()->create([
                    'username' => 'viewer_' . $role,
                    'password' => Hash::make(self::CURRENT),
                    'role' => $role,
                    'is_active' => 1,
                ]));

            $this->actingAs($user)->get('/password')->assertStatus(200)->assertSee('Ganti Password Akun');
        }
    }

    public function test_guest_cannot_open_change_password_page(): void
    {
        $this->get('/password')->assertRedirect(route('login'));
        $this->put('/password', [
            'current_password' => self::CURRENT,
            'password' => 'WhateverPass!42',
            'password_confirmation' => 'WhateverPass!42',
        ])->assertRedirect(route('login'));
    }

    public function test_user_can_change_own_password_with_correct_current_password(): void
    {
        $this->actingAs($this->kasir);

        $this->put('/password', [
            'current_password' => self::CURRENT,
            'password' => 'MyNewSecret!42',
            'password_confirmation' => 'MyNewSecret!42',
        ])->assertRedirect(route('password.edit'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('MyNewSecret!42', $this->kasir->fresh()->password));

        $this->post('/logout');
        $this->post('/login', ['username' => 'fixture_kasir', 'password' => 'MyNewSecret!42'])
            ->assertRedirect(route('pos.index'));
    }

    public function test_change_own_password_rejects_wrong_current_password(): void
    {
        $this->actingAs($this->kasir);

        $this->put('/password', [
            'current_password' => 'WrongCurrent!42',
            'password' => 'MyNewSecret!42',
            'password_confirmation' => 'MyNewSecret!42',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check(self::CURRENT, $this->kasir->fresh()->password));
    }

    public function test_change_own_password_rejects_reused_current_password(): void
    {
        $this->actingAs($this->kasir);

        $this->put('/password', [
            'current_password' => self::CURRENT,
            'password' => self::CURRENT,
            'password_confirmation' => self::CURRENT,
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::CURRENT, $this->kasir->fresh()->password));
    }

    public function test_change_own_password_rejects_weak_or_mismatched_password(): void
    {
        $this->actingAs($this->kasir);

        $this->put('/password', [
            'current_password' => self::CURRENT,
            'password' => 'short1',
            'password_confirmation' => 'short1',
        ])->assertSessionHasErrors('password');

        $this->put('/password', [
            'current_password' => self::CURRENT,
            'password' => 'MismatchPass!42',
            'password_confirmation' => 'DifferentPass!42',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::CURRENT, $this->kasir->fresh()->password));
    }

    public function test_sidebar_exposes_change_password_entry_point(): void
    {
        $this->actingAs($this->kasir);

        $this->get('/pos')
            ->assertStatus(200)
            ->assertSee(route('password.edit'), false)
            ->assertSee('Ganti Password Saya', false);
    }
}
