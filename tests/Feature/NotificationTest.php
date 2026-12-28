<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Challenge;
use App\Models\Game;
use App\Models\Notice;
use App\Models\PushDevice;
use App\Models\User;
use App\Services\Notifications\FirebaseCredentials;
use Database\Seeders\PlayzoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(10, 0));
        config(['services.firebase.project_id' => 'playzo-test', 'playzo.notice_timezone' => 'Asia/Amman']);
        Http::preventStrayRequests();
        $this->mock(FirebaseCredentials::class, function ($mock) {
            $mock->shouldReceive('configured')->andReturn(true);
            $mock->shouldReceive('token')->andReturn('test-access');
            $mock->shouldReceive('forget');
        });
        $this->seed(PlayzoCatalogSeeder::class);
    }

    private function admin(bool $allow = true): Admin
    {
        $admin = Admin::forceCreate(['name' => 'Test', 'username' => 'admin'.(int) $allow, 'password' => bcrypt('test'), 'is_super' => false]);
        if ($allow) {
            $admin->givePermissionTo('manage-notifications');
        }

        return $admin;
    }

    private function device(User $user, string $letter, string $locale = 'ar', bool $reminders = true): string
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('playzo', ['*'], now()->addDay())->plainTextToken;
        $this->withToken($token)->putJson('/api/v1/me/push-device', [
            'fid' => str_repeat($letter, 22), 'locale' => $locale, 'platform' => 'android', 'reminders' => $reminders,
        ])->assertNoContent();

        return $token;
    }

    private function create(array $overrides = []): Notice
    {
        return Notice::create($overrides + [
            'dedupe_key' => (string) Str::uuid(), 'source' => 'manual', 'audience' => 'all', 'title' => 'عنوان', 'body' => 'تجربة',
            'title_en' => 'Hello', 'body_en' => 'Try this', 'send_at' => now(), 'expires_at' => now()->addHour(),
        ]);
    }

    public function test_device_belongs_to_one_session_moves_between_users_and_is_revoked_on_logout(): void
    {
        $this->putJson('/api/v1/me/push-device')->assertUnauthorized();
        $one = User::factory()->create();
        $two = User::factory()->create();
        $first = $this->device($one, 'a');
        $this->assertNotSame(str_repeat('a', 22), DB::table('push_devices')->first()->fid);
        $this->assertArrayNotHasKey('fid', PushDevice::first()->toArray());
        $this->withToken($first)->putJson('/api/v1/me/push-device', ['fid' => 'bad'])->assertUnprocessable();
        $second = $this->device($two, 'a');
        $this->assertDatabaseCount('push_devices', 1);
        $this->assertDatabaseHas('push_devices', ['user_id' => $two->id]);
        $this->withToken($second)->deleteJson('/api/v1/me/push-device')->assertNoContent();
        $this->assertDatabaseCount('push_devices', 0);
        $this->device($one, 'b');
        $this->postJson('/api/v1/logout')->assertNoContent();
        $this->assertDatabaseCount('push_devices', 0);
    }

    public function test_admin_permissions_validation_deduplication_scheduling_and_cancel(): void
    {
        $this->actingAs($this->admin(false), 'admin')->get('/admin/notifications')->assertForbidden();
        $this->post('/admin/notifications')->assertForbidden();
        $this->actingAs($this->admin(), 'admin')->get('/admin/notifications')->assertOk()->assertSee('الإشعارات');
        $data = ['title' => 'Hello', 'body' => 'Play', 'audience' => 'country', 'key' => (string) Str::uuid(), 'confirmed' => 1];
        $this->post('/admin/notifications', $data)->assertSessionHasErrors('country');
        $data += ['country' => 'jo', 'scheduled' => now('Asia/Amman')->addHour()->format('Y-m-d\TH:i')];
        $this->post('/admin/notifications', $data)->assertSessionHasNoErrors();
        $this->post('/admin/notifications', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('notices', 1);
        $notice = Notice::first();
        $this->assertEquals('JO', $notice->country);
        $this->assertEquals(now()->addHour()->timestamp, $notice->send_at->timestamp);
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->assertNull($notice->refresh()->published_at);
        $this->delete('/admin/notifications/'.$notice->id)->assertRedirect();
        $this->travel(2)->hours();
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->assertNull($notice->refresh()->published_at);
        $this->assertNotNull($notice->cancelled_at);
        $this->put('/admin/notifications/schedule', ['cadence' => 'off', 'send_time' => '18:00', 'weekday' => 3])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('notice_schedules', ['cadence' => 'off']);
    }

    public function test_country_delivery_is_localized_and_inbox_read_state_is_private(): void
    {
        Http::fake(['fcm.googleapis.com/*' => Http::response(['name' => 'accepted'])]);
        $player = User::factory()->create(['country' => 'JO']);
        $token = $this->device($player, 'c');
        $this->device($player, 'd', 'en');
        $other = $this->device(User::factory()->create(['country' => 'PS']), 'e');
        $notice = $this->create(['audience' => 'country', 'country' => 'JO', 'game_id' => Game::first()->id]);
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('playzo:notifications')->assertSuccessful();
        }
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://fcm.googleapis.com/v1/projects/playzo-test/messages:send'
            && $r->hasHeader('Authorization', 'Bearer test-access')
            && $r['message']['fid'] === str_repeat('d', 22)
            && $r['message']['notification']['title'] === 'Hello'
            && $r['message']['data']['screen'] === 'game'
            && $r['message']['data']['notice_id'] === (string) $notice->id);
        Http::assertSent(fn (Request $r) => $r['message']['notification']['title'] === 'عنوان');
        $this->assertDatabaseCount('notice_recipients', 1);
        $this->withToken($other)->getJson('/api/v1/notifications')->assertJsonCount(0, 'data');
        $path = '/api/v1/notifications/'.$notice->id.'/read';
        $this->putJson($path)->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/notifications', ['lang' => 'ar'])->assertOk()
            ->assertJsonPath('unread', 1)->assertJsonPath('data.0.title', 'عنوان');
        $this->putJson($path)->assertJsonPath('data.read', true);
        $this->getJson('/api/v1/notifications')->assertJsonPath('unread', 0);
    }

    public function test_reminders_use_live_challenge_respect_completion_and_opt_out_and_run_once(): void
    {
        Http::fake(['fcm.googleapis.com/*' => Http::response(['name' => 'accepted'])]);
        $this->device(User::factory()->create(), 'a', 'ar', false);
        $completed = User::factory()->create();
        $this->device($completed, 'b');
        $this->device(User::factory()->create(), 'c');
        $challenge = Challenge::where('type', 'daily')->firstOrFail();
        DB::table('play_sessions')->insert(['id' => (string) Str::uuid(), 'game_id' => $challenge->game_id, 'user_id' => $completed->id, 'challenge_id' => $challenge->id, 'started_at' => now()->subMinute(), 'finished_at' => now()]);
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->assertDatabaseCount('notices', 0);
        $this->travel(5)->hours();
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->assertDatabaseCount('notices', 1);
        $this->assertDatabaseHas('notices', ['challenge_id' => $challenge->id]);
        $this->assertDatabaseMissing('notice_recipients', ['user_id' => $completed->id]);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['message']['fid'] === str_repeat('c', 22) && $r['message']['data']['screen'] === 'challenge');
    }

    public function test_scheduled_messages_follow_publication_order_and_old_devices_do_not_receive_new_pushes(): void
    {
        Http::fake(['fcm.googleapis.com/*' => Http::response(['name' => 'accepted'])]);
        $user = User::factory()->create();
        $this->device($user, 'f');
        $scheduled = $this->create(['send_at' => now()->addMinute()]);
        $immediate = $this->create();
        app(\App\Services\Notifications\PublishNotices::class)->run();
        $user->tokens()->delete();
        $this->travel(2)->minutes();
        $this->artisan('playzo:notifications')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertDatabaseHas('push_deliveries', ['notice_id' => $immediate->id, 'status' => 'skipped']);
        $this->device($user, 'g');
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('data.0.id', $scheduled->id);
        $this->getJson('/api/v1/notifications?before='.$scheduled->id)->assertOk()
            ->assertJsonPath('data.0.id', $immediate->id)->assertJsonCount(1, 'data');
    }

    public function test_weekly_reminder_waits_for_its_day_and_stops_when_disabled(): void
    {
        $settings = DB::table('notice_schedules');
        $settings->update(['cadence' => 'weekly', 'send_time' => '13:00', 'weekday' => now()->addDay()->isoWeekday()]);
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->assertDatabaseCount('notices', 0);
        $this->travel(1)->day();
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->assertDatabaseHas('notices', ['source' => 'weekly']);
        $settings->update(['cadence' => 'off']);
        $this->travel(7)->days();
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->assertDatabaseCount('notices', 1);
    }

    public function test_retry_after_invalid_installations_and_targeting(): void
    {
        Http::fake(['fcm.googleapis.com/*' => Http::sequence()
            ->push([], 429, ['Retry-After' => '180'])
            ->push(['error' => ['details' => [['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED']]]], 404)]);
        $player = User::factory()->create();
        $this->device($player, 'a');
        $this->device(User::factory()->create(), 'b');
        $this->create(['player_id' => $player->id, 'audience' => 'player']);
        $this->artisan('playzo:notifications')->assertSuccessful();
        $this->travel(2)->minutes();
        $this->artisan('playzo:notifications')->assertSuccessful();
        Http::assertSentCount(1);
        $this->travel(2)->minutes();
        $this->artisan('playzo:notifications')->assertSuccessful();
        Http::assertSentCount(2);
        $this->assertDatabaseCount('push_devices', 1);
        $this->assertDatabaseHas('push_deliveries', ['status' => 'failed', 'reason' => 'unregistered', 'attempts' => 2]);
        $this->assertDatabaseCount('notice_recipients', 1);
    }
}
