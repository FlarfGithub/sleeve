<?php

namespace App\Http\Controllers;

use App\Services\Media\AssetIngestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssetController extends Controller
{
    /**
     * Upload a media asset for a release
     */
    public function upload(Request $request, int $releaseId)
    {
        $data = $request->validate([
            'file' => 'required|file|max:512000', // 500MB
            'role' => 'required|string|in:master,cover,voice_note,early_demo,music_video,bts,phone_clip,original',
            'rights_consent' => 'boolean',
        ]);

        $release = DB::table('releases')->where('id', $releaseId)->first();
        
        if (!$release) {
            abort(404, 'Release not found');
        }

        $ingestService = new AssetIngestService();
        
        try {
            $result = $ingestService->ingest(
                $request->file('file'),
                $release->artist_id,
                $releaseId,
                $data['role'],
                $data['rights_consent'] ?? false
            );

            // Generate proxy for video assets
            if ($result['metadata']['width'] ?? false) {
                try {
                    $proxyKey = $ingestService->generateProxy($result['asset_id']);
                    $result['proxy_url'] = $proxyKey ? Storage::disk('local')->url($proxyKey) : null;
                } catch (\Exception $e) {
                    // Proxy generation failed, but asset is uploaded
                    $result['proxy_error'] = $e->getMessage();
                }
            }

            return response()->json([
                'asset_id' => $result['asset_id'],
                'existed' => $result['existed'],
                'url' => Storage::disk('local')->url($result['object_key']),
                'metadata' => $result['metadata'] ?? [],
                'proxy_url' => $result['proxy_url'] ?? null,
            ], $result['existed'] ? 200 : 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Asset upload failed',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * List assets for a release
     */
    public function index(int $releaseId)
    {
        $assets = DB::table('media_assets')
            ->where('release_id', $releaseId)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($asset) {
                return [
                    'id' => $asset->id,
                    'role' => $asset->role,
                    'mime_type' => $asset->mime_type,
                    'duration_ms' => $asset->duration_ms,
                    'width' => $asset->width,
                    'height' => $asset->height,
                    'orientation' => $asset->orientation,
                    'url' => Storage::disk('local')->url($asset->object_key),
                    'created_at' => $asset->created_at,
                ];
            });

        return response()->json(['assets' => $assets]);
    }
}
