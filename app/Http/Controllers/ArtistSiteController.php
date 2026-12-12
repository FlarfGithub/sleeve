<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Services\ArtistSiteBuilder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ArtistSiteController extends Controller
{
    public function __construct(
        private ArtistSiteBuilder $siteBuilder
    ) {}

    /**
     * Show artist site editor
     */
    public function edit(Album $album)
    {
        $site = $this->siteBuilder->getSiteData($album);

        return Inertia::render('ArtistSite/Editor', [
            'album' => $album->load(['artist', 'tracks', 'media']),
            'site' => $site,
            'templates' => $this->siteBuilder->getAvailableTemplates(),
        ]);
    }

    /**
     * Update site configuration
     */
    public function update(Request $request, Album $album)
    {
        $validated = $request->validate([
            'template' => 'required|string',
            'sections' => 'required|array',
            'sections.*.type' => 'required|string',
            'sections.*.order' => 'required|integer',
            'sections.*.visible' => 'required|boolean',
            'sections.*.config' => 'sometimes|array',
            'primary_action' => 'required|string|in:play,watch,tickets,merch',
            'colors' => 'sometimes|array',
            'bio' => 'sometimes|string|max:1000',
        ]);

        $site = $this->siteBuilder->updateSite($album, $validated);

        return response()->json([
            'message' => 'Site updated successfully',
            'site' => $site,
            'preview_url' => route('artist.show', $album),
        ]);
    }

    /**
     * Public artist site view
     */
    public function show(Album $album)
    {
        $site = $this->siteBuilder->getSiteData($album);

        return Inertia::render('ArtistSite/Public', [
            'album' => $album->load(['artist', 'tracks.media', 'events']),
            'site' => $site,
            'merch' => $this->siteBuilder->getMerchProducts($album),
            'events' => $album->events()->where('status', '!=', 'cancelled')->get(),
        ]);
    }

    /**
     * Generate site from natural language command
     */
    public function command(Request $request, Album $album)
    {
        $validated = $request->validate([
            'command' => 'required|string|max:200',
        ]);

        $result = $this->siteBuilder->applyCommand($album, $validated['command']);

        return response()->json([
            'message' => 'Command applied',
            'changes' => $result['changes'],
            'site' => $result['site'],
        ]);
    }
}
