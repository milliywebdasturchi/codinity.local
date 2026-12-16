<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create(['username' => 'parol']);
        $data = ['password' => 'new-secret-123', 'password_confirmation' => 'new-secret-123'];

        $this->actingAs($user)->put(route('profile.password.update'), $data + ['current_password' => 'wrong-one'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('profile.password.update'), $data + ['current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));
        $this->get(route('profile.edit'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_session_with_an_old_password_is_signed_out(): void
    {
        $user = User::factory()->create(['username' => 'eski']);
        $this->actingAs($user)->get(route('profile.edit'))->assertOk();

        $user->forceFill(['password' => 'changed-elsewhere-1'])->save();

        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_avatar_upload_is_validated_replaced_and_respects_privacy(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['username' => 'rasm']);

        $this->actingAs($user)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->create('a.php', 10, 'text/php')])
            ->assertSessionHasErrors('avatar');
        $this->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('a.png', 100, 100)])
            ->assertSessionHasNoErrors();
        $first = $user->profile()->value('avatar_path');
        Storage::disk('local')->assertExists($first);

        $this->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('b.jpg', 100, 100)]);
        Storage::disk('local')->assertMissing($first);
        $this->get(route('profiles.avatar', 'rasm'))->assertOk();
        $this->get(route('profiles.show', 'rasm'))->assertOk()->assertSee(route('profiles.avatar', 'rasm'));

        $user->profile()->update(['is_public' => false]);
        $this->actingAs(User::factory()->create())->get(route('profiles.avatar', 'rasm'))->assertNotFound();

        $this->actingAs($user)->delete(route('profile.avatar.destroy'))->assertRedirect();
        $this->assertNull($user->profile()->value('avatar_path'));
        $this->assertSame([], Storage::disk('local')->allFiles('avatars'));
    }
}
