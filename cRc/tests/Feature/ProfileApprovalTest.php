<?php

namespace Tests\Feature;

use App\Models\ProfileChangeRequest;
use App\Models\User;
use App\Notifications\ProfileChangeRequested;
use App\Notifications\ProfileChangeReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** An agent's profile details change only once an admin approves them. */
class ProfileApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['full_name' => 'Boss Admin']);
        $this->agent = User::factory()->agent()->create(['full_name' => 'Old Name', 'phone' => null]);
    }

    private function send(array $extra): void
    {
        $this->actingAs($this->agent->fresh())->put(route('account.update'), $extra + [
            '_modal' => 'profile-edit', 'full_name' => $this->agent->fresh()->full_name, 'email' => $this->agent->fresh()->email,
        ])->assertSessionHasNoErrors();
    }

    private function pending(): ProfileChangeRequest
    {
        return ProfileChangeRequest::where('status', 'pending')->sole();
    }

    /** A real 1x1 PNG: this PHP has no GD to draw one. */
    private function picture(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    public function test_nothing_changes_until_an_admin_approves(): void
    {
        $this->send(['full_name' => 'New Name', 'phone' => '9800000007', 'role' => 'admin']);

        $this->assertSame('Old Name', $this->agent->fresh()->full_name);
        $this->assertTrue($this->pending()->created_at->between(now()->subMinute(), now()), 'stamped with the app clock');
        $this->assertSame(['full_name' => 'New Name', 'phone' => '9800000007'], $this->pending()->proposed());
        $this->assertSame(ProfileChangeRequested::class, $this->admin->notifications()->sole()->type);
        $this->get(route('account.show'))->assertSee('Waiting for admin approval')->assertSee('New Name');

        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertSee('Profile requests <span class="pill late">1</span>', false);
        $this->get(route('notifications.open', $this->admin->notifications()->sole()->id))->assertRedirect(route('admin.profile-requests.index'));
        $this->get(route('admin.profile-requests.index'))->assertSee('Old Name')->assertSee('New Name')->assertSee('Approve');

        $this->post(route('admin.profile-requests.approve', $this->pending()))->assertSessionHas('status', 'Approved. The profile is updated.');

        $fresh = $this->agent->fresh();
        $this->assertSame(['New Name', '9800000007', 'agent'], [$fresh->full_name, $fresh->phone, $fresh->role]);
        $this->assertSame(ProfileChangeReviewed::class, $this->agent->notifications()->sole()->type);
        $this->actingAs($fresh)->get(route('notifications.index'))->assertSee('Boss Admin approved your profile change');
        $this->get(route('account.show'))->assertDontSee('Waiting for admin approval');
    }

    public function test_a_rejected_request_changes_nothing_and_cannot_be_approved_later(): void
    {
        $this->send(['full_name' => 'New Name']);
        $request = $this->pending();

        $this->actingAs($this->admin)->post(route('admin.profile-requests.reject', $request));
        $this->post(route('admin.profile-requests.approve', $request))->assertSessionHas('status', 'That request was already handled or replaced.');

        $this->assertSame('Old Name', $this->agent->fresh()->full_name);
        $this->assertStringContainsString('rejected', json_encode($this->agent->notifications()->sole()->data));
    }

    public function test_resending_replaces_the_request_and_the_agent_can_withdraw_it(): void
    {
        $this->send(['full_name' => 'First Try']);
        $first = $this->pending();
        $this->send(['full_name' => 'Second Try']);

        // The admin still has the first one on screen: it must not apply.
        $this->actingAs($this->admin)->post(route('admin.profile-requests.approve', $first));
        $this->assertSame('Old Name', $this->agent->fresh()->full_name);
        $this->assertSame('Second Try', $this->pending()->proposed()['full_name']);

        // Sending the saved values again, or Cancel, withdraws it.
        $this->send([]);
        $this->assertSame(0, ProfileChangeRequest::where('status', 'pending')->count());

        $this->send(['full_name' => 'Third Try']);
        $this->delete(route('account.request.cancel'))->assertRedirect(route('account.show'));
        $this->assertSame(0, ProfileChangeRequest::where('status', 'pending')->count());
    }

    public function test_the_password_changes_at_once_without_approval(): void
    {
        $this->send(['password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1', 'current_password' => 'password']);

        $this->assertTrue(Hash::check('new-secret-1', $this->agent->fresh()->password_hash));
        $this->assertSame(0, ProfileChangeRequest::count());
    }

    public function test_a_photo_waits_for_approval_and_unused_files_are_deleted(): void
    {
        Storage::fake();

        $this->send(['photo' => $this->picture('one.png')]);
        $first = $this->pending()->proposed()['photo_path'];
        $this->assertNull($this->agent->fresh()->photo_path);

        // Sending other details keeps the waiting photo; a new photo throws the old file away.
        $this->send(['full_name' => 'New Name']);
        $this->assertSame($first, $this->pending()->proposed()['photo_path']);
        $this->send(['photo' => $this->picture('two.png')]);
        $second = $this->pending()->proposed()['photo_path'];
        Storage::assertMissing($first);

        $this->actingAs($this->admin)->get(route('admin.profile-requests.photo', $this->pending()))->assertOk();
        $this->post(route('admin.profile-requests.approve', $this->pending()));
        $this->assertSame($second, $this->agent->fresh()->photo_path);

        // A rejected photo is deleted, the one in use stays.
        $this->send(['photo' => $this->picture('three.png')]);
        $third = $this->pending()->proposed()['photo_path'];
        $this->actingAs($this->admin)->post(route('admin.profile-requests.reject', $this->pending()));
        Storage::assertMissing($third);
        Storage::assertExists($second);
    }

    public function test_only_admins_decide(): void
    {
        $this->send(['full_name' => 'New Name']);
        $request = $this->pending();

        $this->get(route('admin.profile-requests.index'))->assertForbidden();
        $this->post(route('admin.profile-requests.approve', $request))->assertForbidden();
        $this->post(route('admin.profile-requests.reject', $request))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('account.request.cancel'))->assertForbidden();

        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_a_taken_email_or_a_deleted_account_is_not_applied(): void
    {
        $this->send(['email' => 'wanted@example.com', 'current_password' => 'password']);
        $request = $this->pending();
        User::factory()->agent()->create(['email' => 'wanted@example.com']);

        $this->actingAs($this->admin)->post(route('admin.profile-requests.approve', $request))
            ->assertSessionHas('status', 'The new email is now used by another account. Reject this request.');
        $this->assertNotSame('wanted@example.com', $this->agent->fresh()->email);

        $this->agent->delete();
        $this->post(route('admin.profile-requests.approve', $request))->assertSessionHas('status', 'That account has been deleted.');
        $this->get(route('admin.profile-requests.index'))->assertSee('No requests are waiting.');
    }
}
