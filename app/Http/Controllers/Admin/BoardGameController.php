<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BoardGame;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class BoardGameController extends Controller
{
    public function index(): View
    {
        return view('admin.games.index', ['games' => BoardGame::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.games.form', ['game' => new BoardGame(['is_active' => true, 'category' => 'family'])]);
    }

    public function edit(BoardGame $game): View
    {
        return view('admin.games.form', ['game' => $game]);
    }

    public function store(Request $request, ImageService $images): RedirectResponse
    {
        $game = new BoardGame(['sort_order' => (int) BoardGame::max('sort_order') + 10]);
        $this->save($request, $game, $images);

        return redirect()->route('admin.games.index')->with('status', 'Игра добавлена.');
    }

    public function update(Request $request, BoardGame $game, ImageService $images): RedirectResponse
    {
        $this->save($request, $game, $images);

        return redirect()->route('admin.games.index')->with('status', 'Игра сохранена.');
    }

    public function destroy(BoardGame $game, ImageService $images): RedirectResponse
    {
        $images->delete($game->image_url, $game->variants);
        $game->delete();

        return back()->with('status', 'Игра удалена.');
    }

    private function save(Request $request, BoardGame $game, ImageService $images): void
    {
        $cats = config('izumrud.board_games.categories');
        $data = $request->validate([
            'name_uz' => ['required', 'string', 'max:120'],
            'name_ru' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'description_uz' => ['nullable', 'string', 'max:500'],
            'description_ru' => ['nullable', 'string', 'max:500'],
            'description_en' => ['nullable', 'string', 'max:500'],
            'category' => ['required', Rule::in($cats)],
            'extra_categories' => ['nullable', 'array'],
            'extra_categories.*' => [Rule::in($cats)],
            'min_players' => ['nullable', 'integer', 'between:1,50'],
            'max_players' => ['nullable', 'integer', 'between:1,50', 'gte:min_players'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.config('izumrud.gallery.max_upload_kb')],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $game->fill([
            ...collect($data)->except(['image', 'remove_image', 'extra_categories', 'sort_order'])->all(),
            'extra_categories' => array_values(array_diff($data['extra_categories'] ?? [], [$data['category']])),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? $game->sort_order ?? 0,
        ]);

        if ($request->boolean('remove_image') || $request->hasFile('image')) {
            $images->delete($game->image_url, $game->variants);
            $game->image_url = null;
            $game->variants = null;
        }

        if ($request->hasFile('image')) {
            try {
                $stored = $images->store($request->file('image'), 'board-games', 'izumrud-board-game-'.($data['name_en'] ?: $data['name_ru']));
                $game->image_url = $stored['path'];
                $game->variants = $stored['variants'];
            } catch (RuntimeException) {
                throw ValidationException::withMessages(['image' => 'Файл не является корректным изображением.']);
            }
        }

        $game->save();
    }
}
