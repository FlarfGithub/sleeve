<?php

namespace App\Http\Controllers;

use App\Services\Jackpot\ProjectStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

final class WorkspaceController extends Controller
{
    private function distribution(?string $at): array
    {
        $status = $at ? 'distributed' : 'draft';
        return [
            'mode' => 'simulated',
            'status' => $status,
            'distributed_at' => $at,
            'platforms' => collect(['spotify', 'apple_music', 'youtube_music', 'deezer'])
                ->map(fn ($platform) => ['platform' => $platform, 'status' => $status]),
        ];
    }

    public function page(Request $request)
    {
        return Inertia::render('Workspace', ['name' => $request->user()->name]);
    }

    public function index(Request $request)
    {
        return ['releases' => DB::table('releases as r')->join('artists as a', 'a.id', '=', 'r.artist_id')
            ->where('a.user_id', $request->user()->id)->orderByDesc('r.id')
            ->get(['r.id', 'r.title', 'r.release_type', 'r.created_at', 'r.demo_distributed_at'])
            ->map(fn ($release) => [
                'id' => $release->id, 'title' => $release->title, 'release_type' => $release->release_type,
                'created_at' => $release->created_at, 'distribution' => $this->distribution($release->demo_distributed_at),
            ])];
    }

    public function create(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:180', 'release_type' => 'required|in:single,ep,album', 'simulate_distribution' => 'sometimes|boolean']);
        $user = $request->user();
        $distributedAt = !empty($data['simulate_distribution']) ? now()->toDateTimeString() : null;
        $id = DB::transaction(function () use ($user, $data, $distributedAt) {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            $artist = DB::table('artists')->where('user_id', $user->id)->first();
            $artistId = $artist?->id ?? DB::table('artists')->insertGetId([
                'user_id' => $user->id, 'name' => $user->name,
                'slug' => Str::slug($user->name).'-'.Str::lower(Str::random(12)), 'created_at' => now(), 'updated_at' => now(),
            ]);
            abort_if(DB::table('releases')->where('artist_id', $artistId)->count() >= 100, 422, 'Limita de lansări a fost atinsă.');
            return DB::table('releases')->insertGetId([
                'artist_id' => $artistId, 'title' => $data['title'], 'release_type' => $data['release_type'],
                'demo_distributed_at' => $distributedAt, 'published' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        return response()->json(['id' => $id, 'distribution' => $this->distribution($distributedAt)], 201);
    }

    public function distribute(int $releaseId)
    {
        // This is a local demo milestone. Never change public Hub visibility or real platform metadata.
        $at = DB::transaction(function () use ($releaseId) {
            $release = DB::table('releases')->where('id', $releaseId)->lockForUpdate()->first();
            abort_unless($release, 404);
            if ($release->demo_distributed_at !== null) return $release->demo_distributed_at;
            $at = now()->toDateTimeString();
            DB::table('releases')->where('id', $releaseId)->update(['demo_distributed_at' => $at, 'updated_at' => now()]);
            return $at;
        });
        return ['id' => $releaseId, 'distribution' => $this->distribution($at)];
    }

    public function projects(int $releaseId)
    {
        $projects = DB::table('jackpot_projects')->where('release_id', $releaseId)->orderByDesc('id')->limit(30)
            ->get(['id', 'release_id', 'created_at']);
        $states = app(ProjectStatusService::class)->summarize($projects);
        return ['projects' => $states->map(fn ($state, $i) => ['id' => $projects[$i]->id,
            'created_at' => $projects[$i]->created_at, ...$state])];
    }

    public function export(int $jobId)
    {
        $export = DB::table('media_exports')->where('render_job_id', $jobId)->first();
        abort_unless($export && str_starts_with($export->export_url, 'exports/') && Storage::disk('local')->exists($export->export_url), 404);
        return response()->file(Storage::disk('local')->path($export->export_url), [
            'Content-Type' => 'video/mp4', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
