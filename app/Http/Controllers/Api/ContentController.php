<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BoardGame;
use App\Models\GalleryImage;
use App\Services\InstagramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    private function locale(Request $request): string
    {
        $l = (string) $request->query('locale');

        return in_array($l, config('izumrud.locales'), true) ? $l : config('izumrud.default_locale');
    }

    public function gallery(Request $request): JsonResponse
    {
        $locale = $this->locale($request);
        $query = GalleryImage::active();
        if ($request->filled('category') && in_array($request->query('category'), config('izumrud.gallery.categories'), true)) {
            $query->where('category', $request->query('category'));
        }

        return response()->json(['data' => $query->get()->map(fn ($i) => $i->toPublicArray($locale))->values()])
            ->setPublic()->setMaxAge(300);
    }

    public function boardGames(Request $request): JsonResponse
    {
        $locale = $this->locale($request);

        return response()->json(['data' => BoardGame::active()->get()->map(fn ($g) => $g->toPublicArray($locale))->values()])
            ->setPublic()->setMaxAge(300);
    }

    public function instagram(InstagramService $instagram): JsonResponse
    {
        return response()->json([
            'profile_url' => config('izumrud.contacts.instagram_url'),
            'data' => $instagram->posts()->values(),
        ])->setPublic()->setMaxAge(600);
    }
}
