<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** "My profile": opened from the name in the header, for admins and agents, editing only your own details. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function details(User $user, array $extra = []): array
    {
        return $extra + ['_modal' => 'profile-edit', 'full_name' => $user->full_name, 'email' => $user->email];
    }

    /** A real 1x1 PNG: this PHP has no GD to draw one. */
    private function picture(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    public function test_admins_and_agents_open_their_profile_from_the_header(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
            $this->actingAs($user)->get(route($user->homeRoute()))
                ->assertSee('popovertarget="user-menu"', false)
                ->assertSee('<a href="'.route('account.show').'" data-me-open="view">', false)
                ->assertSee('id="me-js"', false)->assertSee($user->email);
            // The profile opens ready to edit: no separate edit step or option.
            $this->get(route('account.show'))->assertOk()->assertSee('value="'.$user->email.'"', false)
                ->assertSee('name="current_password"', false)->assertDontSee('Edit profile')->assertDontSee('Update profile');
        }
    }

    public function test_details_are_saved_without_a_password_and_protected_fields_are_ignored(): void
    {
        $agent = User::factory()->admin()->create();
        $other = User::factory()->agent()->create(['full_name' => 'Someone Else']);

        $this->actingAs($agent)->put(route('account.update'), $this->details($agent, [
            'full_name' => 'New Name', 'phone' => '9800000009', 'designation' => 'Lead', 'department' => 'Support',
            'role' => 'admin', 'is_active' => 0, 'user_id' => $other->user_id, 'password_hash' => 'x',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('account.show'));

        $fresh = $agent->fresh();
        $this->assertSame(['New Name', '9800000009', 'Lead', 'admin'], [$fresh->full_name, $fresh->phone, $fresh->designation, $fresh->role]);
        $this->assertTrue((bool) $fresh->is_active);
        $this->assertSame($agent->password_hash, $fresh->password_hash);
        $this->assertSame('Someone Else', $other->fresh()->full_name);
    }

    public function test_a_photo_can_be_added_shown_and_removed(): void
    {
        Storage::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('account.update'), $this->details($admin, ['photo' => $this->picture('me.png')]))
            ->assertSessionHasNoErrors();
        $path = $admin->fresh()->photo_path;
        Storage::assertExists($path);

        $this->get(route('account.show'))->assertSee($admin->fresh()->photoUrl(), false);
        $this->get(route('users.photo', $admin))->assertOk();
        $this->actingAs(User::factory()->agent()->create())->get(route('users.photo', $admin))->assertNotFound();

        $this->actingAs($admin->fresh())->put(route('account.update'), $this->details($admin, ['remove_photo' => '1']));
        $this->assertNull($admin->fresh()->photo_path);
        Storage::assertMissing($path);

        $this->put(route('account.update'), $this->details($admin, ['photo' => UploadedFile::fake()->create('x.svg', 4, 'image/svg+xml')]))
            ->assertSessionHasErrors('photo');
    }

    public function test_the_name_menu_shows_only_who_you_are_your_details_and_log_out(): void
    {
        $admin = User::factory()->admin()->create(['full_name' => 'Menu Person', 'phone' => null]);
        $menu = function () use ($admin) {
            $html = $this->actingAs($admin->fresh())->get(route('admin.dashboard'))->getContent();
            $from = strpos($html, 'id="user-menu"');

            return substr($html, $from, strpos($html, '</header>') - $from);
        };

        $before = $menu();
        foreach (['Menu Person', 'Administrator', $admin->email, 'Date of birth', 'Not set', 'My profile', 'Log out'] as $text) {
            $this->assertStringContainsString($text, $before);
        }
        $this->assertSame(1, substr_count($before, '<a '), 'My profile is the only link');

        $this->put(route('account.update'), $this->details($admin, ['phone' => '9800000123', 'date_of_birth' => '1995-03-05']))
            ->assertSessionHasNoErrors();

        $this->assertStringContainsString('9800000123', $menu());
        $this->assertStringContainsString('5 Mar 1995', $menu());
        $this->put(route('account.update'), $this->details($admin, ['date_of_birth' => now()->addDay()->format('Y-m-d')]))
            ->assertSessionHasErrors('date_of_birth');
    }

    public function test_a_new_email_or_password_needs_the_current_password(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        $change = ['email' => 'new@example.com', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'];

        foreach ([[], ['current_password' => 'wrong']] as $attempt) {
            $this->put(route('account.update'), array_merge($this->details($user), $change, $attempt))->assertSessionHasErrors('current_password');
        }
        $this->assertSame($user->email, $user->fresh()->email);

        $this->put(route('account.update'), array_merge($this->details($user), $change, ['current_password' => 'password']))->assertSessionHasNoErrors();

        $this->assertSame('new@example.com', $user->fresh()->email);
        $this->assertTrue(Hash::check('new-secret-1', $user->fresh()->password_hash));
    }

    public function test_bad_input_changes_nothing(): void
    {
        $taken = User::factory()->agent()->create();
        $user = User::factory()->agent()->create();
        $this->actingAs($user);

        $this->put(route('account.update'), array_merge($this->details($user), ['email' => $taken->email, 'current_password' => 'password']))
            ->assertSessionHasErrors('email');
        $this->put(route('account.update'), array_merge($this->details($user), ['full_name' => '']))->assertSessionHasErrors('full_name');
        $this->put(route('account.update'), array_merge($this->details($user), ['password' => 'short', 'password_confirmation' => 'short', 'current_password' => 'password']))
            ->assertSessionHasErrors('password');

        $this->assertSame([$user->email, $user->full_name], [$user->fresh()->email, $user->fresh()->full_name]);
    }
}
