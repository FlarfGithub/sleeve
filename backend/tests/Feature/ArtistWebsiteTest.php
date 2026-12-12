<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Middleware;
use Tests\TestCase;

final class ArtistWebsiteTest extends TestCase
{
    use RefreshDatabase;

    private const PROFILE = ['name' => 'Night Train', 'bio' => 'Two voices from Cluj.'];
    private const CONSENT = ['publication_consent' => true];

    private function page(string $path): TestResponse
    {
        return $this->get($path, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(Middleware::class)->version(request()),
        ])->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_profile_is_private_until_explicit_publication_and_revoked_urls_stay_dead(): void
    {
        $this->get('/workspace/artist')->assertRedirect('/login');
        $this->putJson('/api/v1/artist', self::PROFILE)->assertUnauthorized();
        $this->actingAs(User::factory()->unverified()->create())
            ->postJson('/api/v1/artist/publish', self::CONSENT)->assertForbidden();

        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->page('/workspace/artist')->assertJsonPath('component', 'ArtistSettings')
            ->assertJsonPath('props.url', null)->assertJsonPath('props.releases', []);
        $this->postJson('/api/v1/artist/publish', self::CONSENT)->assertNotFound();
        $this->putJson('/api/v1/artist', ['name' => ' ', 'bio' => str_repeat('x', 1201)])
            ->assertJsonValidationErrors(['name', 'bio']);
        $this->putJson('/api/v1/artist', self::PROFILE + ['website_token' => Str::random(32)])
            ->assertOk()->assertJsonPath('url', null);
        $this->postJson('/api/v1/artist/publish')->assertJsonValidationErrors('publication_consent');
        $this->page('/workspace/artist')->assertJsonPath('props.profile', self::PROFILE)->assertJsonPath('props.url', null);
        $url = $this->postJson('/api/v1/artist/publish', self::CONSENT)->assertOk()->json('url');
        $this->assertMatchesRegularExpression('#^/artists/[A-Za-z0-9]{32}$#', $url);
        $this->postJson('/api/v1/artist/publish', self::CONSENT)->assertJsonPath('url', $url);
        $this->app['auth']->guard()->logout();
        $this->page($url)->assertJsonPath('component', 'Artist')->assertJsonPath('props.profile', self::PROFILE)
            ->assertJsonMissingPath('props.user_id')->assertJsonMissingPath('props.profile.id')->assertDontSee($owner->email);

        $this->actingAs(User::factory()->create());
        $this->putJson('/api/v1/artist', ['user_id' => $owner->id, 'name' => 'Other', 'bio' => null])->assertOk();
        $this->deleteJson('/api/v1/artist/publish', ['user_id' => $owner->id])->assertOk();
        $this->page($url)->assertJsonPath('props.profile', self::PROFILE);
        $this->actingAs($owner)->deleteJson('/api/v1/artist/publish')->assertOk()->assertJsonPath('url', null);
        $this->get($url)->assertNotFound();
        $this->postJson('/api/v1/artist/publish', self::CONSENT)->assertOk();
        $this->get($url)->assertNotFound();
    }

    public function test_preview_and_site_follow_only_this_artists_current_public_pages(): void
    {
        $this->actingAs(User::factory()->create());
        $this->hub('Other artist');
        $this->event('Other event');
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/v1/artist', self::PROFILE)->assertOk();
        [$release, $hub] = $this->hub('First light');
        $this->page($hub)->assertJsonPath('props.artistUrl', null);
        $site = $this->postJson('/api/v1/artist/publish', self::CONSENT)->assertOk()->json('url');
        $this->page($hub)->assertJsonPath('props.artistUrl', $site);
        [$event, $show] = $this->event('Launch night');
        $this->postJson('/api/v1/releases', ['title' => 'Private', 'release_type' => 'ep', 'simulate_distribution' => true])->assertCreated();
        [$hidden] = $this->hub('Stale Hub');
        DB::table('releases')->where('id', $hidden)->update(['published' => false]);
        [$draft] = $this->event('Private show');
        DB::table('events')->where('id', $draft)->update(['status' => 'draft']);
        [$crowdfunded] = $this->event('Not a public ticket page');
        DB::table('events')->where('id', $crowdfunded)->update(['is_crowdfunded' => true]);

        foreach (['/workspace/artist', $site] as $path) {
            $this->page($path)->assertJsonCount(1, 'props.releases')->assertJsonCount(1, 'props.events')
                ->assertJsonPath('props.releases.0.url', $hub)->assertJsonPath('props.events.0.url', $show)
                ->assertJsonMissingPath('props.releases.0.render_job_id')->assertJsonMissingPath('props.events.0.id');
        }
        $this->deleteJson('/api/v1/events/'.$event.'/publish')->assertOk();
        $this->page($site)->assertJsonPath('props.events', []);
        $this->deleteJson('/api/v1/artist/publish')->assertOk();
        $this->page($hub)->assertJsonPath('props.artistUrl', null);
        $site = $this->postJson('/api/v1/artist/publish', self::CONSENT)->assertOk()->json('url');
        $this->deleteJson('/api/v1/releases/'.$release.'/hub')->assertOk();
        $this->page($site)->assertJsonPath('props.releases', []);
    }

    private function event(string $title): array
    {
        $id = $this->postJson('/api/v1/events', ['title' => $title, 'city' => 'Cluj', 'venue' => 'Hall',
            'date' => now()->addWeek()->toDateString(), 'capacity' => 10])->assertCreated()->json('id');
        return [$id, $this->postJson('/api/v1/events/'.$id.'/publish', self::CONSENT)->assertOk()->json('url')];
    }

    private function hub(string $title): array
    {
        $id = $this->postJson('/api/v1/releases', ['title' => $title, 'release_type' => 'single'])->assertCreated()->json('id');
        $project = DB::table('jackpot_projects')->insertGetId(['release_id' => $id, 'revision_id' => 'test-'.$id, 'status' => 'ready']);
        $timeline = DB::table('jackpot_timelines')->insertGetId(['project_id' => $project, 'recipe_type' => 'moving_sleeve',
            'timeline_data' => '{}', 'timeline_hash' => hash('sha256', $title)]);
        $job = DB::table('render_jobs')->insertGetId(['timeline_id' => $timeline, 'variant_id' => 'A', 'status' => 'completed']);
        $token = Str::random(32);
        DB::table('release_hubs')->insert(['release_id' => $id, 'render_job_id' => $job, 'public_token' => $token, 'published_at' => now()]);
        DB::table('releases')->where('id', $id)->update(['published' => true]);
        return [$id, '/hub/'.$token];
    }
}