<?php

namespace Tests\Feature\ProfileTest;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

function details(User $user, array $extra = []): array
{
    return $extra + ['_modal' => 'profile-edit', 'full_name' => $user->full_name, 'email' => $user->email];
}

/** A real 1x1 PNG: this PHP has no GD to draw one. */
function picture(string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
}

test('admins and agents open their profile from the header', function () {
    foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
        $this->actingAs($user)->get(route($user->homeRoute()))
            ->assertSee('popovertarget="user-menu"', false)
            ->assertSee('<a href="'.route('account.show').'" data-me-open="view">', false)
            ->assertViewHas('page.props.shell.accountUrl', route('account.show'))->assertSee($user->email);
        // The profile opens ready to edit: no separate edit step or option.
        $this->get(route('account.show'))->assertOk()->assertSee('value="'.$user->email.'"', false)
            ->assertSee('name="current_password"', false)->assertDontSee('Edit profile')->assertDontSee('Update profile');
    }
});

test('details are saved without a password and protected fields are ignored', function () {
    $agent = User::factory()->admin()->create();
    $other = User::factory()->agent()->create(['full_name' => 'Someone Else']);

    $this->actingAs($agent)->put(route('account.update'), details($agent, [
        'full_name' => 'New Name', 'phone' => '9800000009', 'designation' => 'Lead', 'department' => 'Support',
        'role' => 'admin', 'is_active' => 0, 'user_id' => $other->user_id, 'password_hash' => 'x',
    ]))->assertSessionHasNoErrors()->assertRedirect(route('account.show'));

    $fresh = $agent->fresh();
    expect([$fresh->full_name, $fresh->phone, $fresh->designation, $fresh->role])->toBe(['New Name', '9800000009', 'Lead', 'admin']);
    expect((bool) $fresh->is_active)->toBeTrue();
    expect($fresh->password_hash)->toBe($agent->password_hash);
    expect($other->fresh()->full_name)->toBe('Someone Else');
});

test('a photo can be added shown and removed', function () {
    Storage::fake();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('account.update'), details($admin, ['photo' => picture('me.png')]))
        ->assertSessionHasNoErrors();
    $path = $admin->fresh()->photo_path;
    Storage::assertExists($path);

    $this->get(route('account.show'))->assertSee($admin->fresh()->photoUrl(), false);
    $this->get(route('users.photo', $admin))->assertOk();
    $this->actingAs(User::factory()->agent()->create())->get(route('users.photo', $admin))->assertNotFound();

    $this->actingAs($admin->fresh())->put(route('account.update'), details($admin, ['remove_photo' => '1']));
    expect($admin->fresh()->photo_path)->toBeNull();
    Storage::assertMissing($path);

    $this->put(route('account.update'), details($admin, ['photo' => UploadedFile::fake()->create('x.svg', 4, 'image/svg+xml')]))
        ->assertSessionHasErrors('photo');
});

test('the name menu shows only who you are your details and log out', function () {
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
    expect(substr_count($before, '<a '))->toBe(1, 'My profile is the only link');

    $this->put(route('account.update'), details($admin, ['phone' => '9800000123', 'date_of_birth' => '1995-03-05']))
        ->assertSessionHasNoErrors();

    $this->assertStringContainsString('9800000123', $menu());
    $this->assertStringContainsString('5 Mar 1995', $menu());
    $this->put(route('account.update'), details($admin, ['date_of_birth' => now()->addDay()->format('Y-m-d')]))
        ->assertSessionHasErrors('date_of_birth');
});

test('a new email or password needs the current password', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);
    $change = ['email' => 'new@example.com', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'];

    foreach ([[], ['current_password' => 'wrong']] as $attempt) {
        $this->put(route('account.update'), array_merge(details($user), $change, $attempt))->assertSessionHasErrors('current_password');
    }
    expect($user->fresh()->email)->toBe($user->email);

    $this->put(route('account.update'), array_merge(details($user), $change, ['current_password' => 'password']))->assertSessionHasNoErrors();

    expect($user->fresh()->email)->toBe('new@example.com');
    expect(Hash::check('new-secret-1', $user->fresh()->password_hash))->toBeTrue();
});

test('bad input changes nothing', function () {
    $taken = User::factory()->agent()->create();
    $user = User::factory()->agent()->create();
    $this->actingAs($user);

    $this->put(route('account.update'), array_merge(details($user), ['email' => $taken->email, 'current_password' => 'password']))
        ->assertSessionHasErrors('email');
    $this->put(route('account.update'), array_merge(details($user), ['full_name' => '']))->assertSessionHasErrors('full_name');
    $this->put(route('account.update'), array_merge(details($user), ['password' => 'short', 'password_confirmation' => 'short', 'current_password' => 'password']))
        ->assertSessionHasErrors('password');

    expect([$user->fresh()->email, $user->fresh()->full_name])->toBe([$user->email, $user->full_name]);
});
