<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Services\Media\AlbumMedia;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AlbumController
{
    public function __construct(private AlbumMedia $media) {}

    private function owned(Request $request): Builder
    {
        return Album::where('user_id', $request->user()->getAuthIdentifier());
    }

    public function index(Request $request): array
    {
        $albums = $this->owned($request)->latest('updated_at')->latest('id')->get();

        return ['data' => $albums->map->summary()];
    }

    private function metadata(Request $request): array
    {
        $required = $request->isMethod('patch') ? 'sometimes|required' : 'required';

        return $request->validate([
            'title' => $required.'|string|max:160',
            'artist' => $required.'|string|max:160',
            'release_date' => 'nullable|date_format:Y-m-d',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $album = new Album($this->metadata($request));
        $album->user_id = $request->user()->getAuthIdentifier();
        $album->save();

        return response()->json($album->preview(), 201);
    }

    public function show(Request $request, int $album): array
    {
        return $this->owned($request)->findOrFail($album)->preview();
    }

    // Serialize changes on the parent, including numbering and readiness transitions.
    private function change(Request $request, int $album, Closure $edit, ?UploadedFile $upload = null): array
    {
        $path = null;
        if ($upload) {
            $path = $upload->store("albums/$album", 'local');
            abort_unless($path, 503, 'Could not save the upload.');
        }

        try {
            return DB::transaction(function () use ($request, $album, $edit, $path) {
                $record = $this->owned($request)->lockForUpdate()->findOrFail($album);
                $record->ready_at = null;
                $record->demo_distributed_at = null;
                $edit($record, $path);
                $record->touch();

                return $record->unsetRelation('tracks')->preview();
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    public function update(Request $request, int $album): array
    {
        return $this->change($request, $album, fn (Album $record) => $record->fill($this->metadata($request)));
    }

    public function destroy(Request $request, int $album): Response
    {
        DB::transaction(function () use ($request, $album) {
            $record = $this->owned($request)->lockForUpdate()->findOrFail($album);
            $paths = $record->tracks->pluck('audio_path')->push($record->cover_path)->filter()->all();
            $record->delete();
            DB::afterCommit(fn () => Storage::disk('local')->delete($paths));
        });

        return response()->noContent();
    }

    public function uploadCover(Request $request, int $album): array
    {
        $this->owned($request)->findOrFail($album);
        $file = $request->validate([
            'cover' => 'required|file|max:10240|mimetypes:image/jpeg,image/png|dimensions:ratio=1/1,min_width=300,max_width=5000',
        ])['cover'];
        if (! @imagecreatefromstring($file->get())) {
            throw ValidationException::withMessages(['cover' => 'Unreadable cover image.']);
        }

        return $this->change($request, $album, function (Album $record, string $path) {
            if ($old = $record->cover_path) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($old));
            }
            $record->cover_path = $path;
        }, $file);
    }

    public function cover(Request $request, int $album): BinaryFileResponse
    {
        return $this->media->send($this->owned($request)->findOrFail($album)->cover_path);
    }

    public function addTrack(Request $request, int $album): JsonResponse
    {
        $this->owned($request)->findOrFail($album);
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'upload_id' => 'sometimes|uuid',
            'audio' => 'required|file|max:204800|mimetypes:audio/mpeg,audio/wav,audio/x-wav,audio/wave,audio/flac,audio/x-flac',
        ]);
        $duration = $this->media->duration($data['audio']);
        $save = function (Album $record, string $path) use ($data, $duration) {
            $count = $record->tracks()->count();
            if ($count >= Album::MAX_TRACKS) {
                throw ValidationException::withMessages(['tracks' => 'Track limit reached.']);
            }
            $record->tracks()->create([
                'upload_id' => $data['upload_id'] ?? null,
                'title' => $data['title'], 'position' => $count + 1,
                'audio_path' => $path, 'duration_ms' => $duration,
            ]);
        };

        return DB::transaction(function () use ($request, $album, $data, $save) {
            // Serialize retries before storing a second file or resetting approval.
            if (isset($data['upload_id'])) {
                $record = $this->owned($request)->lockForUpdate()->findOrFail($album);
                if ($record->tracks()->where('upload_id', $data['upload_id'])->exists()) {
                    return response()->json($record->preview());
                }
            }

            return response()->json($this->change($request, $album, $save, $data['audio']), 201);
        });
    }

    public function audio(Request $request, int $album, int $track): BinaryFileResponse
    {
        $item = $this->owned($request)->findOrFail($album)->tracks()->findOrFail($track);

        return $this->media->send($item->audio_path);
    }

    public function waveform(Request $request, int $album, int $track): JsonResponse
    {
        $item = $this->owned($request)->findOrFail($album)->tracks()->findOrFail($track);
        $peaks = $this->media->peaks($item->audio_path, $item->duration_ms);

        return response()->json(['peaks' => $peaks], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function renameTrack(Request $request, int $album, int $track): array
    {
        return $this->change($request, $album, function (Album $record) use ($request, $track) {
            $item = $record->tracks()->findOrFail($track);
            $item->update($request->validate(['title' => 'required|string|max:160']));
        });
    }

    public function reorder(Request $request, int $album): array
    {
        return $this->change($request, $album, function (Album $record) use ($request) {
            $data = $request->validate([
                'track_ids' => 'required|array|list|max:'.Album::MAX_TRACKS,
                'track_ids.*' => 'integer:strict|distinct',
            ]);
            $record->reorder($data['track_ids']);
        });
    }

    public function removeTrack(Request $request, int $album, int $track): array
    {
        return $this->change($request, $album, function (Album $record) use ($track) {
            $item = $record->tracks()->findOrFail($track);
            $item->delete();
            $record->reorder($record->tracks->modelKeys());
            DB::afterCommit(fn () => Storage::disk('local')->delete($item->audio_path));
        });
    }

    public function distribute(Request $request, int $album): array
    {
        return DB::transaction(function () use ($request, $album) {
            $record = $this->owned($request)->lockForUpdate()->findOrFail($album);
            if ($record->preview()['status'] !== 'ready') {
                throw ValidationException::withMessages(['album' => 'Approve a complete album before simulation.']);
            }
            if (! $record->demo_distributed_at) {
                $record->demo_distributed_at = now()->toDateTimeString();
                $record->save();
            }

            return $record->preview();
        });
    }

    public function ready(Request $request, int $album): array
    {
        return $this->change($request, $album, function (Album $record) use ($request) {
            $request->validate(['rights_consent' => 'required|accepted']);
            if ($issues = $record->preview()['issues']) {
                throw ValidationException::withMessages($issues);
            }
            $record->ready_at = now();
        });
    }
}