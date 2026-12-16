<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_manages_technologies(): void
    {
        $member = User::factory()->create();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']));

        $this->actingAs($member)->get(route('admin.technologies.index'))->assertForbidden();
        $this->post(route('admin.technologies.store'), ['name' => 'Go', 'category' => 'language'])->assertForbidden();

        $this->actingAs($admin)->post(route('admin.technologies.store'), ['name' => 'C++', 'category' => 'language'])->assertSessionHasNoErrors();
        $this->post(route('admin.technologies.store'), ['name' => 'C#', 'category' => 'language'])->assertSessionHasNoErrors();
        $this->assertSame(['c', 'c-2'], Technology::orderBy('id')->pluck('slug')->all());

        $technology = Technology::first();
        $member->technologies()->attach($technology);
        $this->put(route('admin.technologies.update', $technology->id), ['name' => 'C++ 20', 'category' => 'tools'])->assertSessionHasNoErrors();
        $this->get(route('admin.technologies.index'))->assertOk()->assertSee('C++ 20');

        $this->delete(route('admin.technologies.destroy', $technology->id))->assertRedirect();
        $this->assertModelMissing($technology);
        $this->assertDatabaseCount('user_technologies', 0);
    }

    public function test_new_avatar_removes_the_old_file(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['username' => 'avatar_user']);
        // A real 1x1 PNG, so the test does not need the GD extension.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

        $this->actingAs($user)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->createWithContent('a.png', $png)])->assertSessionHasNoErrors();
        $first = $user->profile()->first()->avatar_path;
        $this->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->createWithContent('b.png', $png)])->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($first);
        $this->assertCount(1, Storage::disk('local')->files('avatars'));
    }
}
