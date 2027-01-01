<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Game;
use App\Models\User;
use App\Models\Watch;
use Database\Seeders\PlayzoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(12, 0));
        $this->seed(PlayzoCatalogSeeder::class);
    }

    private function play(User $user, bool $live = true, string $key = 'original-%'): string
    {
        Sanctum::actingAs($user);
        $game = Game::where('catalog_key', 'like', $key)->first();
        $id = $this->postJson('/api/v1/games/'.$game->id.'/sessions', compact('live'))->assertCreated()->json('data.id');
        $this->travel(15)->seconds();
        $this->postJson("/api/v1/sessions/$id/pulse", ['watch_id' => null])->assertNoContent();

        return $id;
    }

    private function ask(User $viewer, User $host)
    {
        Sanctum::actingAs($viewer);

        return $this->postJson('/api/v1/live/'.$host->id, ['offer' => "v=0 offer\r\n"]);
    }

    public function test_only_consenting_players_of_originals_are_listed(): void
    {
        [$host, $private, $external, $viewer] = User::factory()->count(4)->create();
        $this->getJson('/api/v1/live')->assertUnauthorized();
        $this->play($host);
        $this->play($private, false);
        $this->play($external, true, 'mento-%');
        Sanctum::actingAs($host);
        $this->getJson('/api/v1/live')->assertOk()->assertJsonCount(0, 'data');
        Sanctum::actingAs($viewer);
        $this->getJson('/api/v1/live')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $host->id)->assertJsonMissingPath('data.0.email')
            ->assertJsonPath('connection.relay', false);
        $this->ask($viewer, $private)->assertNotFound();
        $this->travel(50)->seconds();
        $this->getJson('/api/v1/live')->assertJsonCount(0, 'data');
    }

    public function test_host_approves_one_viewer_and_can_remove_them(): void
    {
        [$host, $viewer, $other] = User::factory()->count(3)->create();
        $session = $this->play($host);
        $id = $this->ask($viewer, $host)->assertCreated()->json('data.id');
        $this->ask($other, $host)->assertStatus(409);
        $this->getJson("/api/v1/watches/$id")->assertNotFound();
        Sanctum::actingAs($viewer);
        $this->putJson("/api/v1/watches/$id", ['status' => 'accepted', 'answer' => 'self'])->assertForbidden();
        $this->getJson("/api/v1/watches/$id")->assertJsonPath('data.status', 'pending');

        Sanctum::actingAs($host);
        $this->postJson("/api/v1/sessions/$session/pulse")->assertNoContent();
        $this->postJson("/api/v1/sessions/$session/pulse", ['watch_id' => null])->assertOk()
            ->assertJsonPath('watch.id', $id)->assertJsonPath('watch.name', $viewer->name)->assertJsonPath('watch.offer', "v=0 offer\r\n");
        $this->putJson("/api/v1/watches/$id", ['status' => 'accepted'])->assertUnprocessable();
        $this->putJson("/api/v1/watches/$id", ['status' => 'accepted', 'answer' => 'v=0 answer'])->assertOk();
        $this->postJson("/api/v1/sessions/$session/pulse", ['watch_id' => $id])->assertNoContent();
        Sanctum::actingAs($viewer);
        $this->getJson("/api/v1/watches/$id")->assertJsonPath('data.status', 'accepted')->assertJsonPath('data.answer', 'v=0 answer');
        $this->ask($other, $host)->assertStatus(409);

        Sanctum::actingAs($host);
        $this->putJson("/api/v1/watches/$id", ['status' => 'ended'])->assertOk();
        $this->assertDatabaseHas('watches', ['id' => $id, 'status' => 'ended', 'offer' => null, 'answer' => null]);
        $this->ask($other, $host)->assertCreated();
    }

    public function test_requests_expire_and_a_lost_host_app_frees_the_seat(): void
    {
        [$host, $viewer] = User::factory()->count(2)->create();
        $session = $this->play($host);
        $id = $this->ask($viewer, $host)->assertCreated()->json('data.id');
        $this->travel(Watch::WAIT_SECONDS)->seconds();
        $this->getJson("/api/v1/watches/$id")->assertJsonPath('data.status', 'declined');
        Sanctum::actingAs($host);
        $this->putJson("/api/v1/watches/$id", ['status' => 'accepted', 'answer' => 'late'])->assertStatus(409);
        $this->postJson("/api/v1/sessions/$session/pulse", ['watch_id' => null])->assertNoContent();
        $id = $this->ask($viewer, $host)->assertCreated()->json('data.id');
        Sanctum::actingAs($host);
        $this->putJson("/api/v1/watches/$id", ['status' => 'accepted', 'answer' => 'ok'])->assertOk();
        $this->postJson("/api/v1/sessions/$session/pulse", ['watch_id' => null])->assertNoContent();
        $this->assertEquals('ended', Watch::find($id)->status);
    }

    public function test_reporting_blocks_both_players_and_reaches_admins(): void
    {
        [$host, $viewer] = User::factory()->count(2)->create();
        $this->play($host);
        $id = $this->ask($viewer, $host)->assertCreated()->json('data.id');
        Sanctum::actingAs($host);
        $this->putJson("/api/v1/watches/$id", ['status' => 'declined', 'report' => true])->assertOk();
        $this->ask($viewer, $host)->assertNotFound();
        $this->getJson('/api/v1/live')->assertJsonCount(0, 'data');
        $admin = Admin::forceCreate(['name' => 'Ops', 'username' => 'ops', 'password' => bcrypt('test-ops'), 'is_super' => false]);
        $this->actingAs($admin, 'admin')->get('/admin/reports')->assertForbidden();
        $admin->givePermissionTo('view-players');
        $this->actingAs($admin, 'admin')->get('/admin/reports')->assertOk()->assertSee($viewer->name);
    }

    public function test_relay_credentials_are_temporary(): void
    {
        config(['playzo.turn_url' => 'turn:relay.example.org', 'playzo.turn_secret' => 'hidden']);
        Sanctum::actingAs(User::factory()->create());
        $response = $this->getJson('/api/v1/live')->assertJsonPath('connection.relay', true)->assertDontSee('hidden');
        $server = $response->json('connection.servers.1');
        $this->assertSame(base64_encode(hash_hmac('sha1', $server['username'], 'hidden', true)), $server['credential']);
        $this->assertSame(now()->addHours(2)->timestamp, (int) $server['username']);
    }

    public function test_likes_are_counted_separately_from_saves(): void
    {
        $game = Game::originals()->first();
        foreach ([true, true, false] as $liked) {
            Sanctum::actingAs(User::factory()->create());
            $this->putJson('/api/v1/games/'.$game->id.'/state', compact('liked'))->assertOk()->assertJsonPath('data.liked', $liked);
        }
        $this->getJson('/api/v1/games/'.$game->id)->assertJsonPath('data.likes', 2)
            ->assertJsonPath('data.is_liked', false)->assertJsonPath('data.is_favorite', false);
    }

    public function test_every_language_reaches_messages_and_games(): void
    {
        foreach (config('playzo.languages') as $lang) {
            app()->setLocale($lang);
            $this->assertStringContainsString('50', __('playzo.beat', ['score' => 50]));
            $this->assertNotSame('access.enter', __('access.enter'));
            $page = $this->get('/originals/quiz?lang='.$lang)->assertOk()->assertSee('lang="'.$lang.'"', false);
            in_array($lang, ['ar', 'en'], true)
                ? $page->assertDontSee('/words/', false) : $page->assertSee("/words/$lang.js?v=", false);
        }
        $this->get('/originals/quiz?lang=xx')->assertSee('lang="ar"', false);
    }

    public function test_import_adds_playable_games_once(): void
    {
        config(['playzo.gamepix_sid' => '77']);
        $row = fn ($id, $extra = []) => $extra + [
            'id' => $id, 'title' => "Tom &amp; $id", 'category' => 'match-3', 'orientation' => 'portrait',
            'url' => "https://play.gamepix.com/$id/embed?sid=77", 'banner_image' => "https://img.gamepix.com/$id.png",
        ];
        Http::fake(['feeds.gamepix.com/*' => fn ($request) => Http::response(['items' => $request['page'] == 1 ? [
            $row('best'), $row('second'), $row('wide', ['orientation' => 'landscape']), $row('fake', ['url' => 'https://evil.example/x']),
        ] : []])]);
        $this->artisan('playzo:import-games gamepix')->expectsOutput('Added 2 games. Skipped 2.')->assertSuccessful();
        $this->artisan('playzo:import-games gamepix')->expectsOutput('Added 0 games. Skipped 4.')->assertSuccessful();
        $this->artisan('playzo:import-games other')->assertFailed();
        $game = Game::latest('id')->first();
        $this->assertSame(['gamepix-best', 'Tom & best', 'puzzle'], [$game->catalog_key, $game->name, $game->category->slug]);
        $this->getJson('/api/v1/games/'.$game->id)->assertJsonPath('data.provider', 'GamePix')->assertJsonPath('data.score_mode', 'time_only');
        $this->assertSame(27, Game::scorable()->count());
    }
}
