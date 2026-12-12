<?php

namespace App\Http\Controllers;

use App\Services\Merch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class MerchController extends Controller
{
    private function owned(Request $request)
    {
        return DB::table('merch_products as m')->join('artists as a', 'a.id', '=', 'm.artist_id')
            ->where('a.user_id', $request->user()->id)->select('m.*');
    }

    public function index(Request $request)
    {
        return ['products' => $this->owned($request)->orderByDesc('m.id')->get()->map(fn ($p) => Merch::summary($p))];
    }

    public function create(Request $request)
    {
        $data = $request->validate([
            'release_id' => 'required|integer|exists:releases,id',
            'kind' => 'required|in:shirt,poster',
            'title' => 'required|string|max:120',
            'design' => 'required|array', 'design.text' => 'required|string|max:200', 'design.color' => 'required|regex:/^#[0-9a-f]{6}$/i',
            'design.size' => 'nullable|in:small,medium,large', 'design.position' => 'nullable|in:center,top-left,top-right',
            'price_eur' => 'required|integer|min:5|max:200',
            'allow_pickup' => 'nullable|boolean',
        ]);

        abort_unless(DB::table('releases')->where('id', $data['release_id'])->exists(), 404);
        $user = $request->user();
        $id = DB::transaction(function () use ($data, $user) {
            $artist = DB::table('artists')->where('user_id', $user->id)->firstOrFail();
            $release = DB::table('releases')->where('id', $data['release_id'])->first();

            $result = Merch::generate($data['kind'], $data['design'], $release);
            $artworkPath = 'merch/'.$release->id.'/'.$data['kind'].'_'.Str::random(12).'.png';
            Storage::disk(config('media.disk'))->put($artworkPath, $result['artwork']);

            $mockupPath = 'merch/'.$release->id.'/mockup_'.Str::random(12).'.png';
            Storage::disk(config('media.disk'))->put($mockupPath, $result['mockup']);

            $printPath = 'merch/'.$release->id.'/print_'.Str::random(12).'.jpg';
            Storage::disk(config('media.disk'))->put($printPath, $result['print']);

            $id = DB::table('merch_products')->insertGetId([
                'artist_id' => $artist->id, 'release_id' => $data['release_id'],
                'product_type' => $data['kind'], 'print_artwork_url' => $artworkPath,
                'mockup_url' => $mockupPath, 'dpi_verified' => true,
                'price_eur' => $data['price_eur'], 'allow_concert_pickup' => $data['allow_pickup'] ?? false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $id;
        });
        return response()->json(['id' => $id], 201);
    }

    public function download(Request $request, int $id, string $file)
    {
        abort_unless($this->owned($request)->where('m.id', $id)->exists(), 404);
        $product = DB::table('merch_products')->where('id', $id)->firstOrFail();

        $path = match ($file) {
            'mockup' => $product->mockup_url,
            'print' => str_replace('.png', '.pdf', $product->print_artwork_url),
            default => abort(404),
        };

        abort_unless(Storage::disk(config('media.disk'))->exists($path), 404);
        return Storage::disk(config('media.disk'))->download($path);
    }
}
