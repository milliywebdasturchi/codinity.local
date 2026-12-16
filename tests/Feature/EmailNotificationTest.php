<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Notifications\Channels\SafeMailChannel;
use App\Notifications\ProjectApplicationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class EmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_preferences_and_account_state_control_email(): void
    {
        $user = User::factory()->create(['username' => 'xat']);
        $notification = $this->notification($user);

        $this->assertSame(['database', SafeMailChannel::class], $notification->via($user));
        $this->assertSame(['database'], $notification->via(User::factory()->unverified()->create()));

        $this->actingAs($user)->put(route('profile.email-preferences.update'), ['categories' => ['forum']])
            ->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame(['database'], $notification->via($user));
        $this->assertTrue($user->wantsEmail('forum'));
        $this->get(route('profile.edit'))->assertOk();

        $user->forceFill(['email_preferences' => null, 'blocked_at' => now()]);
        $this->assertSame(['database'], $notification->via($user));
    }

    public function test_email_uses_the_recipients_language(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('locale.update', 'ru'));
        $this->assertSame('ru', $user->fresh()->preferredLocale());

        app()->setLocale('uz');
        $user->refresh()->notify($this->notification($user));

        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertSame(
            trans('ui.notification_new_project_application', ['project' => 'Loyiha'], 'ru'),
            $messages->first()->getOriginalMessage()->getSubject()
        );
    }

    public function test_unreachable_mail_server_keeps_the_in_app_notification(): void
    {
        $user = User::factory()->create();
        $this->mock(\Illuminate\Contracts\Mail\Factory::class)
            ->shouldReceive('mailer')->once()->andThrow(new TransportException('down'));

        $user->notify($this->notification($user));

        $this->assertSame(1, $user->notifications()->count());
    }

    private function notification(User $author): ProjectApplicationNotification
    {
        $project = Project::create([
            'author_id' => $author->id, 'title' => 'Loyiha', 'slug' => 'loyiha-'.$author->id, 'summary' => 'S',
            'description' => 'D', 'goal' => 'G', 'difficulty' => 'beginner', 'type' => 'team',
            'max_participants' => 3, 'status' => 'open',
        ]);

        return new ProjectApplicationNotification('new_project_application', $project);
    }
}
