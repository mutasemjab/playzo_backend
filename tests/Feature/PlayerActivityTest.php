<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Game;
use App\Models\PlaySession;
use App\Models\User;
use App\Services\Competition\SessionTracker;
use App\Services\Players\ActivityReport;
use Database\Seeders\PlayzoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlayerActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(12, 0));
        $this->seed(PlayzoCatalogSeeder::class);
    }

    private function admin(bool $allowed = true): Admin
    {
        $admin = Admin::forceCreate([
            'name' => 'Analytics', 'username' => 'studio'.(int) $allowed,
            'password' => bcrypt('test-ops'), 'is_super' => false,
        ]);
        if ($allowed) {
            $admin->givePermissionTo('view-players');
        }

        return $admin;
    }

    private function start(User $user, Game $game): string
    {
        Sanctum::actingAs($user);

        return $this->postJson('/api/v1/games/'.$game->id.'/sessions')->assertCreated()->json('data.id');
    }

    public function test_seed_is_repeatable_and_respects_editor_decisions(): void
    {
        $this->assertDatabaseCount('games', 77);
        $this->getJson('/api/v1/originals?per_page=30')->assertOk()->assertJsonCount(27, 'data');
        foreach (Game::originals()->get() as $game) {
            $this->get('/'.$game->url.'?lang=en')->assertOk()->assertSee('data-game="'.$game->originalSlug().'"', false);
            $this->assertFileExists(base_path($game->cover));
        }
        $game = Game::originals()->first();
        $game->update(['status' => 'archived']);
        $this->seed(PlayzoCatalogSeeder::class);
        $this->assertDatabaseCount('games', 77);
        $this->getJson('/api/v1/originals?per_page=30')->assertJsonCount(26, 'data');
        $this->get('/'.$game->url)->assertNotFound();
        $this->get('/originals/unknown')->assertNotFound();
    }

    public function test_recent_games_are_private_distinct_and_published(): void
    {
        $this->getJson('/api/v1/recent')->assertUnauthorized();
        $user = User::factory()->create();
        [$first, $last] = Game::originals()->limit(2)->get();
        foreach ([$first, $last, $last] as $game) {
            $id = $this->start($user, $game);
            $this->travel(12)->seconds();
            $this->postJson('/api/v1/sessions/'.$id.'/finish')->assertOk();
        }
        $this->getJson('/api/v1/recent')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $last->id);
        $last->update(['status' => 'archived']);
        $this->getJson('/api/v1/recent')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first->id);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/recent')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_daily_quest_rewards_distinct_targets_once_per_day(): void
    {
        $user = User::factory()->create();
        $games = Game::originals()->limit(4)->get();
        foreach ([[0, 60, 1], [0, 70, 1], [1, 59, 1], [1, 60, 2], [2, 75, 3], [3, 85, 3]] as [$index, $score, $progress]) {
            $id = $this->start($user, $games[$index]);
            $this->travel(21)->seconds();
            $this->postJson('/api/v1/sessions/'.$id.'/finish', compact('score'))->assertOk()
                ->assertJsonPath('data.profile.daily_originals', $progress);
        }
        $this->assertDatabaseHas('rewards', ['user_id' => $user->id, 'title' => 'Mind Sprinter']);
        $this->assertSame(1, $user->getConnection()->table('rewards')
            ->where('reason', 'like', 'daily-originals:%')->where('xp', 40)->where('coins', 8)->count());
        $this->travel(1)->day();
        $this->assertSame(0, \App\Services\Players\DailyQuest::progress($user));
    }

    public function test_only_permitted_admins_can_review_registrations_and_activity(): void
    {
        $player = User::factory()->create(['email' => 'alex@example.org', 'country' => 'JO']);
        $this->get('/admin/players')->assertRedirect();
        $this->actingAs($this->admin(false), 'admin');
        foreach (['/players', '/players/'.$player->id, '/insights'] as $page) {
            $this->get('/admin'.$page)->assertForbidden();
        }
        $this->actingAs($this->admin(), 'admin');
        $this->get('/admin/players?country=jo&search=alex')->assertOk()->assertSee($player->email)->assertDontSee($player->password);
        $this->get('/admin/players?country=FR')->assertOk()->assertDontSee($player->email);
        $this->get('/admin/players/'.$player->id)->assertOk()->assertSee($player->email);
        $this->get('/admin/insights?lang=en')->assertOk()->assertSee('Game insights');
        $this->get('/admin/insights?sort=id')->assertSessionHasErrors('sort');
        $this->get('/admin/games')->assertForbidden();
    }

    public function test_reports_aggregate_replays_without_counting_ratings_twice(): void
    {
        $game = Game::originals()->first();
        foreach ([['JO', 2, 5], ['FR', 1, 3]] as [$country, $count, $rating]) {
            $player = User::factory()->create(compact('country'));
            for ($i = 0; $i < $count; $i++) {
                $id = $this->start($player, $game);
                $this->travel(21)->seconds();
                $this->postJson('/api/v1/sessions/'.$id.'/finish', ['score' => 60])->assertOk();
            }
            $this->putJson('/api/v1/games/'.$game->id.'/state', ['favorite' => true, 'rating' => $rating])->assertOk();
        }
        $report = app(ActivityReport::class);
        $row = $report->breakdown([], false)->first();
        $this->assertEquals([2, 3, 63, 21, 1, 2, 4], [$row->audience, $row->rounds, $row->duration, $row->average, $row->repeaters, $row->favorites, $row->rating]);
        $this->assertEquals(42, $report->summary(['country' => 'JO'])->duration);
        $this->assertEquals(0, $report->summary(['from' => today()->addDay()->toDateString()])->audience);
        $this->actingAs($this->admin(), 'admin');
        $this->get('/admin/insights?sort=average')->assertOk()->assertSee('00:01:03');
        $this->get('/admin/players/'.$player->id)->assertOk()->assertSee('00:00:21')->assertSee($game->name);
    }

    public function test_heartbeats_are_scoped_capped_and_never_award_an_abandoned_session(): void
    {
        $player = User::factory()->create();
        $game = Game::originals()->first();
        $id = $this->start($player, $game);
        $pulse = '/api/v1/sessions/'.$id.'/pulse';
        $this->travel(15)->seconds();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson($pulse)->assertNotFound();
        Sanctum::actingAs($player);
        $this->postJson($pulse)->assertNoContent();
        $this->postJson($pulse)->assertNoContent();
        $this->travel(300)->seconds();
        $this->postJson($pulse)->assertNoContent();
        $next = $this->start($player, $game);
        $this->assertDatabaseHas('play_sessions', ['id' => $id, 'end_reason' => 'replaced', 'seconds' => 45]);
        $this->travel(7)->seconds();
        $this->postJson('/api/v1/sessions/'.$next.'/pulse', ['leave' => true])->assertNoContent();
        $this->postJson('/api/v1/sessions/'.$next.'/pulse', ['leave' => true])->assertNoContent();
        $this->postJson('/api/v1/sessions/'.$next.'/finish', ['score' => 111])->assertNotFound();
        $this->assertDatabaseHas('game_players', ['game_id' => $game->id, 'seconds' => 52, 'plays' => 2]);
        $this->assertDatabaseCount('rewards', 0);
        $open = $this->start($player, $game);
        $this->travel(65)->minutes();
        app(SessionTracker::class)->expire();
        $this->assertEquals('expired', PlaySession::find($open)->end_reason);
        $this->assertEquals(52, app(ActivityReport::class)->summary([])->duration);
    }

    public function test_provider_supports_time_but_no_scores_or_rotating_challenges(): void
    {
        $game = Game::where('catalog_key', 'like', 'mento-%')->first();
        $this->getJson('/api/v1/games/'.$game->id)->assertJsonPath('data.score_mode', 'time_only');
        $this->assertEquals(27, Game::scorable()->count());
        $id = $this->start(User::factory()->create(), $game);
        $this->travel(25)->seconds();
        $this->postJson('/api/v1/sessions/'.$id.'/finish', ['score' => 40])->assertUnprocessable();
        $this->postJson('/api/v1/sessions/'.$id.'/finish')->assertOk()->assertJsonPath('data.seconds', 25);
    }
}
