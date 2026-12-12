<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AlbumEngineTest extends TestCase
{
    use RefreshDatabase;

    private const ROOT = '/api/v1/albums';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

    }

    private function audio(string $title): array
    {
        $wav = pack('a4Va4a4VvvVVvva4V', 'RIFF', 16036, 'WAVE', 'fmt ', 16, 1, 1, 8000, 16000, 2, 16, 'data', 16000);

        return ['title' => $title, 'audio' => UploadedFile::fake()->createWithContent('tone.wav', $wav.str_repeat("\0", 16000))];
    }

    public function test_track_order_must_be_an_exact_permutation_and_removal_compacts_positions(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $url = $this->draft().'/tracks';
        $a = $this->postJson($url, $this->audio('Intro'))->assertCreated()->assertJsonPath('tracks.0.duration_ms', 1000)
            ->assertJsonMissingPath('tracks.0.audio_path')->json('tracks.0.id');
        $b = $this->postJson($url, $this->audio('Outro'))->assertCreated()->json('tracks.1.id');
        $other = $this->draft().'/tracks';
        $this->patchJson("$other/$a", ['title' => 'Wrong'])->assertNotFound();
        $this->deleteJson("$other/$a")->assertNotFound();
        $this->getJson("$other/$a/audio")->assertNotFound();
        foreach ([[$a], [$a, $a], [$b, 999], ['fake' => $a, 'keys' => $b]] as $order) {
            $this->putJson("$url/order", ['track_ids' => $order])->assertUnprocessable();
        }
        $this->patchJson("$url/$a", ['title' => 'New'])->assertJsonPath('tracks.0.title', 'New');
        $this->putJson("$url/order", ['track_ids' => [$b, $a]])->assertOk()->assertJsonPath('tracks.0.id', $b);
        $this->deleteJson("$url/$b")->assertOk()->assertJsonPath('tracks.0.position', 1)->assertJsonCount(1, 'tracks');
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_preview_checks_files_and_consent_and_edits_reset_readiness(): void
    {
        Sanctum::actingAs($owner = User::factory()->create());
        $url = $this->draft();
        $this->postJson("$url/ready", ['rights_consent' => true])->assertUnprocessable()
            ->assertJsonValidationErrors(['cover', 'tracks', 'release_date']);
        $this->patchJson($url, ['release_date' => '2028-06-01'])->assertOk();
        $this->postJson("$url/cover", ['cover' => UploadedFile::fake()->image('art.png', 500, 400)])->assertUnprocessable();
        $this->postJson("$url/tracks", ['title' => 'Noise', 'audio' => UploadedFile::fake()->createWithContent('bad.mp3', 'invalid')])->assertUnprocessable();
        $this->assertEmpty(Storage::disk('local')->allFiles());
        foreach (['art.jpg', 'art.png'] as $name) {
            $this->postJson("$url/cover", ['cover' => UploadedFile::fake()->image($name, 500, 500)])
                ->assertOk()->assertJsonMissingPath('cover_path')->assertJsonPath('has_cover', true);
        }
        $id = $this->postJson("$url/tracks", $this->audio('First'))->assertCreated()->json('tracks.0.id');
        $this->postJson("$url/ready", ['rights_consent' => true])->assertUnprocessable()->assertJsonValidationErrors('tracks');
        $this->postJson("$url/tracks", $this->audio('Second'))->assertCreated();
        $this->getJson("$url/preview")->assertJsonPath('issues', [])->assertJsonPath('duration_ms', 2000);
        $this->postJson("$url/ready", ['rights_consent' => false])->assertUnprocessable()->assertJsonValidationErrors('rights_consent');
        $this->postJson("$url/ready", ['rights_consent' => true])->assertJsonPath('status', 'ready');
        $this->getJson($url)->assertJsonPath('status', 'ready');
        $this->getJson("$url/cover")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->getJson("$url/tracks/$id/audio", ['Range' => 'bytes=0-7'])->assertStatus(206);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("$url/cover")->assertNotFound();
        $this->getJson("$url/tracks/$id/audio")->assertNotFound();
        $this->postJson("$url/tracks", $this->audio('Intrusion'))->assertNotFound();
        $this->postJson("$url/ready", ['rights_consent' => true])->assertNotFound();
        $this->getJson("$url/preview")->assertNotFound();
        Sanctum::actingAs($owner);
        $this->patchJson("$url/tracks/$id", ['title' => 'Changed'])->assertJsonPath('status', 'draft');
        $disk = Storage::disk('local');
        $this->assertCount(3, $disk->allFiles());
        $disk->delete($disk->allFiles()[0]);
        $this->postJson("$url/ready", ['rights_consent' => true])->assertUnprocessable();
        $this->deleteJson($url)->assertNoContent();
        $this->assertEmpty($disk->allFiles());
        $this->assertDatabaseCount('album_tracks', 0);
    }

    public function test_demo_view_is_standalone(): void
    {
        $this->get('/album-demo')->assertOk()->assertSee('Album Engine')->assertSee('indexedDB')->assertSee('Bearer');
    }

    public function test_a_sanctum_bearer_can_create_an_album(): void
    {
        $owner = User::factory()->create();
        $this->withToken($owner->createToken('album-test')->plainTextToken);
        $this->draft();
        $this->assertDatabaseHas('albums', ['user_id' => $owner->id, 'title' => 'Nocturne']);
    }

    private function draft(): string
    {
        $id = $this->postJson(self::ROOT, ['title' => 'Nocturne', 'artist' => 'Mira', 'user_id' => 999, 'status' => 'ready'])
            ->assertCreated()->assertJsonPath('status', 'draft')->assertJsonPath('tracks', [])
            ->assertJsonMissingPath('user_id')->json('id');

        return self::ROOT.'/'.$id;
    }

    public function test_albums_are_private_and_only_the_owner_can_manage_them(): void
    {
        $this->getJson(self::ROOT)->assertUnauthorized();
        Sanctum::actingAs($owner = User::factory()->create());
        $this->postJson(self::ROOT, ['title' => ' ', 'release_date' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors(['artist', 'title', 'release_date']);
        $url = $this->draft();
        $this->patchJson($url, ['title' => 'Blue', 'release_date' => '2028-05-04'])->assertOk();
        $this->getJson($url)->assertJsonPath('title', 'Blue')->assertJsonPath('release_date', '2028-05-04');
        $this->getJson(self::ROOT)->assertJsonCount(1, 'data');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson(self::ROOT)->assertJsonCount(0, 'data');
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, ['title' => 'Other'])->assertNotFound();
        $this->deleteJson($url)->assertNotFound();

        Sanctum::actingAs($owner);
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
    }
}