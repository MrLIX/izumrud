<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class GalleryController extends Controller
{
    public function index(): View
    {
        return view('admin.gallery.index', ['images' => GalleryImage::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function store(Request $request, ImageService $images): RedirectResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.config('izumrud.gallery.max_upload_kb'), 'dimensions:min_width=600,min_height=400,max_width=10000,max_height=10000'],
            'category' => ['required', Rule::in(config('izumrud.gallery.categories'))],
            'alt_uz' => ['required', 'string', 'max:255'],
            'alt_ru' => ['required', 'string', 'max:255'],
            'alt_en' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $stored = $images->store($request->file('image'), 'gallery', 'izumrud-oqtosh-'.$data['category'].'-'.($data['alt_en'] ?: $data['alt_ru']));
        } catch (RuntimeException) {
            return back()->withErrors(['image' => 'Файл не является корректным изображением.'])->withInput();
        }

        GalleryImage::create([
            'image_url' => $stored['path'],
            'variants' => $stored['variants'],
            'width' => $stored['width'],
            'height' => $stored['height'],
            'category' => $data['category'],
            'alt_uz' => $data['alt_uz'],
            'alt_ru' => $data['alt_ru'],
            'alt_en' => $data['alt_en'] ?? null,
            'sort_order' => (int) GalleryImage::max('sort_order') + 10,
            'is_active' => true,
        ]);

        return back()->with('status', 'Фото загружено.');
    }

    public function update(Request $request, GalleryImage $image): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(config('izumrud.gallery.categories'))],
            'alt_uz' => ['required', 'string', 'max:255'],
            'alt_ru' => ['required', 'string', 'max:255'],
            'alt_en' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'between:-100000,100000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $image->update([...$data, 'is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Сохранено.');
    }

    public function move(Request $request, GalleryImage $image): RedirectResponse
    {
        $dir = $request->input('direction') === 'up' ? 'up' : 'down';
        $all = GalleryImage::orderBy('sort_order')->orderBy('id')->get()->values();
        $i = $all->search(fn ($x) => $x->id === $image->id);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($all[$j])) {
            $all->splice(min($i, $j), 2, $dir === 'up' ? [$all[$i], $all[$j]] : [$all[$j], $all[$i]]);
        }
        $all->each(fn ($x, $k) => $x->sort_order !== ($k + 1) * 10 ? $x->update(['sort_order' => ($k + 1) * 10]) : null);

        return back();
    }

    public function destroy(GalleryImage $image, ImageService $images): RedirectResponse
    {
        $images->delete($image->image_url, $image->variants);
        $image->delete();

        return back()->with('status', 'Фото удалено.');
    }
}
