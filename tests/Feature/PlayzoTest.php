<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Challenge;
use App\Models\Game;
use App\Models\User;
use Database\Seeders\DemoGameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlayzoTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));
        Http::fake(['example.org/*' => Http::response('game')]);
        $this->seed(DemoGameSeeder::class);
        $this->game = Game::where('url', 'demo/rush')->firstOrFail();
        $this->user = User::factory()->create(['country' => 'JO']);
    }

    private function submission(): array
    {
        return [
            'name' => 'Sprint', 'description' => 'Collect the flags.',
            'url' => 'https://example.org/play', 'category_id' => $this->game->category_id,
            'target_score' => 100, 'max_score' => 500, 'status' => 'published',
        ];
    }

    private function start(Game $game, array $body = []): string
    {
        return $this->postJson("/api/v1/games/$game->id/sessions", $body)
            ->assertCreated()->json('data.id');
    }

    private function finish(string $id, int $score = 120, int $seconds = 12)
    {
        $this->travel($seconds)->seconds();

        return $this->postJson("/api/v1/sessions/$id/finish", compact('score'));
    }

    private function admin(bool $super = true): Admin
    {
        return Admin::forceCreate([
            'name' => 'Ops', 'username' => 'ops'.(int) $super,
            'password' => bcrypt('test-password'), 'is_super' => $super,
        ]);
    }

    public function test_admin_can_publish_archive_and_moderate_games(): void
    {
        $this->actingAs($this->admin(false), 'admin')->post('/admin/games', $this->submission())->assertForbidden();
        $this->get('/admin/game-sites')->assertForbidden();
        $this->actingAs($this->admin(), 'admin');
        foreach (['', '/games', '/games/create', '/game-sites', '/challenges', '/games/'.$this->game->id.'/edit'] as $path) {
            $this->get('/admin'.$path)->assertOk();
        }
        $this->post('/admin/games', $this->submission())->assertSessionHasNoErrors()->assertRedirect();
        $game = Game::whereName('Sprint')->firstOrFail();
        $this->getJson('/api/v1/feed')->assertOk()->assertJsonFragment(['name' => 'Sprint']);
        $this->put('/admin/games/'.$game->id, ['status' => 'archived'] + $this->submission())->assertSessionHasNoErrors();
        $this->getJson('/api/v1/games/'.$game->id)->assertNotFound();
        $this->getJson('/api/v1/feed')->assertJsonMissing(['name' => 'Sprint']);
    }

    public function test_links_that_refuse_frames_are_rejected(): void
    {
        $this->actingAs($this->admin(), 'admin');
        Http::fake([
            'same.example.com/*' => Http::response('', 200, ['X-Frame-Options' => 'SAMEORIGIN']),
            'listed.example.com/*' => Http::response('', 200, ['Content-Security-Policy' => "default-src *; frame-ancestors https://*.listed.example.com"]),
            'open.example.com/*' => Http::response('', 200, ['Content-Security-Policy' => 'frame-ancestors *', 'X-Frame-Options' => 'DENY']),
            'down.example.com/*' => Http::response('', 500),
        ]);
        foreach (['same', 'listed'] as $host) {
            $this->post('/admin/games', ['url' => "https://$host.example.com/game"] + $this->submission())->assertSessionHasErrors('url');
        }
        foreach (['open', 'down'] as $host) {
            $this->post('/admin/games', ['url' => "https://$host.example.com/game"] + $this->submission())->assertSessionHasNoErrors();
        }
    }

    public function test_reel_shows_every_unseen_game_before_repeating_and_entry_mode_shows_the_newest_first(): void
    {
        foreach (range(1, 30) as $i) {
            Game::forceCreate(['name' => "Game $i", 'published_at' => now()] + $this->submission());
        }
        $bits = function (array $ids) {
            $bytes = array_fill(0, intdiv(max([0, ...$ids]), 8) + 1, 0);
            foreach ($ids as $id) {
                $bytes[intdiv($id, 8)] |= 1 << ($id % 8);
            }

            return base64_encode(pack('C*', ...$bytes));
        };
        $reel = fn (array $seen) => $this->postJson('/api/v1/feed', ['seen' => $bits($seen), 'per_page' => 10])->assertOk()->json('data.*.id');
        $total = Game::published()->count();

        Sanctum::actingAs($this->user);
        $this->finish($this->start($this->game))->assertOk();
        $seen = [];
        while (count($seen) < $total - 1) {
            $fresh = array_slice($reel($seen), 0, $total - 1 - count($seen));
            $this->assertEmpty(array_intersect($fresh, $seen));
            $this->assertNotContains($this->game->id, $fresh, 'A game played on another device waits.');
            $seen = [...$seen, ...$fresh];
        }
        $this->assertSame($this->game->id, $reel($seen)[0]);
        $this->assertNotSame($reel([]), $reel([]), 'Each visit has its own order.');

        $newest = Game::max('id');
        $this->actingAs($this->admin(), 'admin')->put('/admin/entry-mode', ['on' => 1])->assertSessionHasNoErrors();
        $this->get('/admin/games')->assertOk()->assertSee('name="on" value="0"', false);
        $this->assertSame($newest, $reel([$newest])[0]);
        $this->getJson('/api/v1/feed')->assertJsonPath('data.0.id', $newest)->assertJsonPath('entry_mode', true);
        $this->put('/admin/entry-mode', ['on' => 0]);
        $this->assertNotSame($newest, $reel([$newest])[0]);
        $this->actingAs($this->admin(false), 'admin')->put('/admin/entry-mode', ['on' => 1])->assertForbidden();
    }

    public function test_bearer_auth_and_streak(): void
    {
        $credentials = ['email' => 'test@example.org', 'password' => 'testaccount'];
        $request = ['email' => $credentials['email'], 'purpose' => 'register'];
        $this->postJson('/api/v1/auth/code', $request)->assertAccepted();
        $ticket = $this->postJson('/api/v1/auth/verify', $request + ['code' => '1111'])->assertOk()->json('ticket');
        $credentials['phone'] = '+962791234567';
        $token = $this->postJson('/api/v1/register', ['name' => 'Player', 'ticket' => $ticket] + $credentials)
            ->assertCreated()->assertJsonPath('data.streak', 1)->json('token');
        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.streak', 1);
        $this->travel(1)->day();
        $this->getJson('/api/v1/me')->assertJsonPath('data.streak', 2);
        $this->travel(2)->days();
        $this->getJson('/api/v1/me')->assertJsonPath('data.streak', 1);
        $this->postJson('/api/v1/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/login', $credentials)->assertOk()->assertJsonStructure(['token']);
    }

    public function test_feed_changes_with_interests_and_return_visits(): void
    {
        $game = Game::create($this->submission());
        Sanctum::actingAs($this->user);
        $puzzle = Category::whereSlug('puzzle')->value('id');
        $this->patchJson('/api/v1/me', ['preferred_categories' => [$puzzle]])->assertOk();
        $this->getJson('/api/v1/feed')->assertOk()->assertJsonPath('data.0.category.id', $puzzle);
        $this->patchJson('/api/v1/me', ['preferred_categories' => []])->assertOk();
        for ($i = 0; $i < 3; $i++) {
            $this->finish($this->start($this->game), 90, 150)->assertOk();
        }
        $this->getJson('/api/v1/feed')->assertOk()->assertJsonPath('data.0.id', $game->id)
            ->assertJsonStructure(['links', 'meta', 'preload']);
        $this->getJson('/api/v1/everyone')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.players_24h', 1);
        $this->getJson('/api/v1/trending')->assertOk()->assertJsonPath('data.0.id', $this->game->id);
        $this->getJson('/api/v1/games/'.$game->id)->assertOk()->assertJsonPath('similar.0.id', $this->game->id);
        $this->getJson('/api/v1/feed?exclude[]='.$game->id)->assertJsonMissing(['name' => 'Sprint']);
    }

    public function test_ratings_favorites_and_progress_are_personal(): void
    {
        $url = '/api/v1/games/'.$this->game->id;
        Sanctum::actingAs($this->user);
        $this->putJson($url.'/state', ['rating' => 6])->assertUnprocessable();
        $this->putJson($url.'/state', ['favorite' => true, 'rating' => 5, 'progress' => ['level' => 8]])->assertOk();
        $this->getJson('/api/v1/favorites')->assertJsonCount(1, 'data');
        $this->postJson($url.'/sessions')->assertJsonPath('data.progress.level', 8);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson($url)->assertJsonPath('data.is_favorite', false)->assertJsonPath('data.rating', 5);
        $this->postJson($url.'/sessions')->assertJsonPath('data.progress', null);
    }

    public function test_round_and_skill_awards_cannot_be_replayed(): void
    {
        Sanctum::actingAs($this->user);
        $id = $this->start($this->game);
        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->finish($id)->assertNotFound();
        Sanctum::actingAs($this->user);
        $this->finish($id)->assertOk()->assertJsonPath('data.profile.title', 'Speed Demon')
            ->assertJsonPath('data.profile.xp', 60);
        $this->finish($id)->assertStatus(409);
        $this->finish($this->start($this->game))->assertOk()->assertJsonCount(0, 'data.rewards');
        $this->assertDatabaseHas('game_players', ['plays' => 2, 'best_score' => 120]);
        $this->assertDatabaseCount('rewards', 2);
        $this->patchJson('/api/v1/me', ['title' => 'Fake'])->assertUnprocessable();
    }

    public function test_rotations_limits_and_country_leaderboard(): void
    {
        Sanctum::actingAs($this->user);
        $this->getJson('/api/v1/challenges')->assertOk()->assertJsonCount(3, 'data');
        $challenge = Challenge::whereType('sprint')->firstOrFail();
        $game = $challenge->game;
        $payload = ['challenge_id' => $challenge->id];
        $this->finish($this->start($game, $payload), 180, 61)->assertUnprocessable();
        $this->finish($this->start($game, $payload), 140, 60)->assertOk()->assertJsonPath('data.challenge_won', true);
        $this->finish($this->start($game, $payload), 100)->assertOk();
        $url = "/api/v1/games/$game->id/leaderboard?challenge_id=$challenge->id";
        $this->getJson($url.'&country=JO')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.score', 140);
        $this->getJson($url.'&country=AE')->assertJsonCount(0, 'data');
        $this->travel(1)->day();
        $this->getJson('/api/v1/challenges')->assertJsonCount(3, 'data');
        $this->postJson("/api/v1/games/$game->id/sessions", $payload)->assertNotFound();
    }

    public function test_shared_challenge_uses_actual_score_requires_code_and_expires(): void
    {
        Sanctum::actingAs($this->user);
        $url = '/api/v1/games/'.$this->game->id;
        $this->finish($this->start($this->game))->assertOk();
        $card = $this->postJson($url.'/shares', ['challenge' => true, 'score' => 9999])
            ->assertCreated()->assertJsonPath('data.challenge.target', 121)->json('data');
        $this->get($card['url'])->assertOk();
        Sanctum::actingAs(User::factory()->create());
        $payload = ['challenge_id' => $card['challenge']['id']];
        $this->postJson($url.'/sessions', $payload)->assertForbidden();
        $id = $this->start($this->game, $payload + ['code' => $card['code']]);
        $this->finish($id, 121)->assertJsonPath('data.challenge_won', true);
        $this->travel(8)->days();
        $this->getJson('/api/v1/shares/'.$card['code'])->assertOk()->assertJsonPath('data.active', false);
    }

    public function test_replaced_round_is_invalid_and_unscored_finish_cannot_win(): void
    {
        Sanctum::actingAs($this->user);
        $old = $this->start($this->game);
        $round = $this->start($this->game);
        $this->finish($old)->assertNotFound();
        $this->finish($round, $this->game->max_score + 1)->assertUnprocessable();
        $this->postJson("/api/v1/sessions/$round/finish")->assertOk()
            ->assertJsonPath('data.best_score', null)->assertJsonPath('data.profile.xp', 10);

        $challenge = Challenge::whereType('daily')->firstOrFail();
        $round = $this->start($challenge->game, ['challenge_id' => $challenge->id]);
        $this->travel(4)->seconds();
        $this->postJson("/api/v1/sessions/$round/finish")->assertUnprocessable();
        $this->assertDatabaseCount('rewards', 1);
    }

    public function test_shares_are_distinct_and_fall_out_of_trending_window(): void
    {
        $game = Game::create($this->submission());
        Sanctum::actingAs($this->user);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson("/api/v1/games/$game->id/shares")->assertCreated();
        }
        $this->getJson('/api/v1/trending')->assertJsonPath('data.0.id', $game->id)
            ->assertJsonPath('data.0.trend_score', 7);
        $this->getJson('/api/v1/everyone')->assertJsonCount(0, 'data');
        $this->travel(25)->hours();
        $this->getJson('/api/v1/trending')->assertJsonMissing(['name' => $game->name]);
    }

    public function test_admin_can_create_and_end_custom_challenge_and_replace_withdrawn_daily_game(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->post('/admin/challenges', [
            'game_id' => $this->game->id, 'title' => 'Time trial', 'target' => 55,
            'starts_at' => now()->subMinute()->toDateTimeString(), 'ends_at' => now()->addHour()->toDateTimeString(),
            'time_limit' => 90,
        ])->assertSessionHasNoErrors();
        $custom = Challenge::whereType('custom')->firstOrFail();
        $this->assertTrue($custom->isOpen());
        $this->delete('/admin/challenges/'.$custom->id)->assertRedirect();
        $this->assertFalse($custom->refresh()->isOpen());
        $daily = Challenge::whereType('daily')->firstOrFail();
        $daily->game->update(['status' => 'archived']);
        $this->getJson('/api/v1/challenges')->assertOk()->assertJsonCount(3, 'data');
        $this->assertFalse($daily->refresh()->isOpen());
        $this->assertNotSame($daily->game_id, Challenge::active()->whereType('daily')->value('game_id'));
    }

    public function test_submission_can_only_be_revised_by_its_owner_before_publishing(): void
    {
        Sanctum::actingAs($this->user);
        $path = '/api/v1/developer/games';
        $id = $this->postJson($path, $this->submission())->assertCreated()->json('data.id');
        Sanctum::actingAs(User::factory()->create());
        $this->putJson("$path/$id", $this->submission())->assertNotFound();
        Sanctum::actingAs($this->user);
        $this->putJson("$path/$id", ['name' => 'New title'] + $this->submission())
            ->assertOk()->assertJsonPath('data.status', 'pending');
        Game::findOrFail($id)->update(['status' => 'published']);
        $this->putJson("$path/$id", $this->submission())->assertStatus(409);
    }

    public function test_developer_submission_review_and_verified_credit(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->user);
        $path = '/api/v1/developer/games';
        $this->postJson($path, ['url' => 'javascript:alert(1)'] + $this->submission())->assertUnprocessable();
        $data = ['signed_scores' => true] + $this->submission();
        $id = $this->postJson($path, $data + ['image' => UploadedFile::fake()->image('preview.jpg')])
            ->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonMissingPath('data.signing_key')->json('data.id');
        $game = Game::findOrFail($id);
        $this->get($game->coverUrl())->assertOk();
        $this->getJson('/api/v1/games/'.$id)->assertNotFound();
        $key = $this->getJson("$path/$id/key")->assertOk()->json('signing_key');
        $this->actingAs($this->admin(), 'admin')->put('/admin/games/'.$id, $data)->assertSessionHasNoErrors();
        $player = User::factory()->create();
        Sanctum::actingAs($player);
        $this->getJson("$path/$id/key")->assertNotFound();
        $this->getJson("$path/$id/analytics")->assertNotFound();
        for ($i = 0; $i < 2; $i++) {
            $round = $this->start($game);
            $this->finish($round)->assertForbidden();
            $this->postJson("/api/v1/sessions/$round/finish", [
                'score' => 120, 'signature' => hash_hmac('sha256', "$round:120", $key),
            ])->assertOk()->assertJsonPath('data.verified', true);
        }
        Sanctum::actingAs($this->user);
        $this->getJson("$path/$id/analytics")->assertOk()->assertJsonPath('data.players', 1)
            ->assertJsonPath('data.plays', 2)->assertJsonPath('data.estimated_usd_micros', 1000);
    }
}
