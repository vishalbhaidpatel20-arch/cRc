<?php

namespace Tests\Feature\ProfileApprovalTest;

use App\Models\ProfileChangeRequest;
use App\Models\User;
use App\Notifications\ProfileChangeRequested;
use App\Notifications\ProfileChangeReviewed;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['full_name' => 'Boss Admin']);
    $this->agent = User::factory()->agent()->create(['full_name' => 'Old Name', 'phone' => null]);
});

function send(array $extra): void
{
    test()->actingAs(test()->agent->fresh())->put(route('account.update'), $extra + [
        '_modal' => 'profile-edit', 'full_name' => test()->agent->fresh()->full_name, 'email' => test()->agent->fresh()->email,
    ])->assertSessionHasNoErrors();
}

function pending(): ProfileChangeRequest
{
    return ProfileChangeRequest::where('status', 'pending')->sole();
}

/** A real 1x1 PNG: this PHP has no GD to draw one. */
function picture(string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
}

test('nothing changes until an admin approves', function () {
    send(['full_name' => 'New Name', 'phone' => '9800000007', 'role' => 'admin']);

    expect($this->agent->fresh()->full_name)->toBe('Old Name');
    expect(pending()->created_at->between(now()->subMinute(), now()))->toBeTrue('stamped with the app clock');
    expect(pending()->proposed())->toBe(['full_name' => 'New Name', 'phone' => '9800000007']);
    expect($this->admin->notifications()->sole()->type)->toBe(ProfileChangeRequested::class);
    $this->get(route('account.show'))->assertSee('Waiting for admin approval')->assertSee('New Name');

    $this->actingAs($this->admin)->get(route('admin.users.index'))->assertSee('Profile requests <span class="pill late">1</span>', false);
    $this->get(route('notifications.open', $this->admin->notifications()->sole()->id))->assertRedirect(route('admin.profile-requests.index'));
    $this->get(route('admin.profile-requests.index'))->assertSee('Old Name')->assertSee('New Name')->assertSee('Approve');

    $this->post(route('admin.profile-requests.approve', pending()))->assertSessionHas('status', 'Approved. The profile is updated.');

    $fresh = $this->agent->fresh();
    expect([$fresh->full_name, $fresh->phone, $fresh->role])->toBe(['New Name', '9800000007', 'agent']);
    expect($this->agent->notifications()->sole()->type)->toBe(ProfileChangeReviewed::class);
    $this->actingAs($fresh)->get(route('notifications.index'))->assertSee('Boss Admin approved your profile change');
    $this->get(route('account.show'))->assertDontSee('Waiting for admin approval');
});

test('a rejected request changes nothing and cannot be approved later', function () {
    send(['full_name' => 'New Name']);
    $request = pending();

    $this->actingAs($this->admin)->post(route('admin.profile-requests.reject', $request));
    $this->post(route('admin.profile-requests.approve', $request))->assertSessionHas('status', 'That request was already handled or replaced.');

    expect($this->agent->fresh()->full_name)->toBe('Old Name');
    $this->assertStringContainsString('rejected', json_encode($this->agent->notifications()->sole()->data));
});

test('resending replaces the request and the agent can withdraw it', function () {
    send(['full_name' => 'First Try']);
    $first = pending();
    send(['full_name' => 'Second Try']);

    // The admin still has the first one on screen: it must not apply.
    $this->actingAs($this->admin)->post(route('admin.profile-requests.approve', $first));
    expect($this->agent->fresh()->full_name)->toBe('Old Name');
    expect(pending()->proposed()['full_name'])->toBe('Second Try');

    // Sending the saved values again, or Cancel, withdraws it.
    send([]);
    expect(ProfileChangeRequest::where('status', 'pending')->count())->toBe(0);

    send(['full_name' => 'Third Try']);
    $this->delete(route('account.request.cancel'))->assertRedirect(route('account.show'));
    expect(ProfileChangeRequest::where('status', 'pending')->count())->toBe(0);
});

test('the password changes at once without approval', function () {
    send(['password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1', 'current_password' => 'password']);

    expect(Hash::check('new-secret-1', $this->agent->fresh()->password_hash))->toBeTrue();
    expect(ProfileChangeRequest::count())->toBe(0);
});

test('a photo waits for approval and unused files are deleted', function () {
    Storage::fake();

    send(['photo' => picture('one.png')]);
    $first = pending()->proposed()['photo_path'];
    expect($this->agent->fresh()->photo_path)->toBeNull();

    // Sending other details keeps the waiting photo; a new photo throws the old file away.
    send(['full_name' => 'New Name']);
    expect(pending()->proposed()['photo_path'])->toBe($first);
    send(['photo' => picture('two.png')]);
    $second = pending()->proposed()['photo_path'];
    Storage::assertMissing($first);

    $this->actingAs($this->admin)->get(route('admin.profile-requests.photo', pending()))->assertOk();
    $this->post(route('admin.profile-requests.approve', pending()));
    expect($this->agent->fresh()->photo_path)->toBe($second);

    // A rejected photo is deleted, the one in use stays.
    send(['photo' => picture('three.png')]);
    $third = pending()->proposed()['photo_path'];
    $this->actingAs($this->admin)->post(route('admin.profile-requests.reject', pending()));
    Storage::assertMissing($third);
    Storage::assertExists($second);
});

test('only admins decide', function () {
    send(['full_name' => 'New Name']);
    $request = pending();

    $this->get(route('admin.profile-requests.index'))->assertForbidden();
    $this->post(route('admin.profile-requests.approve', $request))->assertForbidden();
    $this->post(route('admin.profile-requests.reject', $request))->assertForbidden();
    $this->actingAs($this->admin)->delete(route('account.request.cancel'))->assertForbidden();

    expect($request->fresh()->status)->toBe('pending');
});

test('a taken email or a deleted account is not applied', function () {
    send(['email' => 'wanted@example.com', 'current_password' => 'password']);
    $request = pending();
    User::factory()->agent()->create(['email' => 'wanted@example.com']);

    $this->actingAs($this->admin)->post(route('admin.profile-requests.approve', $request))
        ->assertSessionHas('status', 'The new email is now used by another account. Reject this request.');
    $this->assertNotSame('wanted@example.com', $this->agent->fresh()->email);

    $this->agent->delete();
    $this->post(route('admin.profile-requests.approve', $request))->assertSessionHas('status', 'That account has been deleted.');
    $this->get(route('admin.profile-requests.index'))->assertSee('No requests are waiting.');
});
