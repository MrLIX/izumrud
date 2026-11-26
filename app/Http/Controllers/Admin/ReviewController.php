<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = ReviewStatus::tryFrom((string) $request->query('status'));
        $reviews = Review::query()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(30)->withQueryString();

        $counts = Review::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.reviews.index', compact('reviews', 'status', 'counts'));
    }

    public function create(): View
    {
        return view('admin.reviews.form', ['review' => new Review(['rating' => 5, 'locale' => 'ru', 'status' => ReviewStatus::Published])]);
    }

    public function store(Request $request, ReviewService $service): RedirectResponse
    {
        $data = $this->validated($request);
        $status = ReviewStatus::from($data['status']);
        unset($data['status']);

        // Ручное добавление реального отзыва (например, полученного в Telegram/WhatsApp).
        $review = Review::create([
            ...$data,
            'status' => ReviewStatus::Pending,
            'notification_status' => NotificationStatus::Skipped,
        ]);
        $review->recordStatusChange(null, ReviewStatus::Pending->value, 'admin', (string) $request->user()->id, $request->user()->name);
        if ($status !== ReviewStatus::Pending) {
            $service->changeStatus($review, $status, 'admin', (string) $request->user()->id, $request->user()->name, false);
        }

        return redirect()->route('admin.reviews.index')->with('status', 'Отзыв добавлен.');
    }

    public function edit(Review $review): View
    {
        return view('admin.reviews.form', ['review' => $review->load('statusHistory')]);
    }

    public function update(Request $request, Review $review, ReviewService $service): RedirectResponse
    {
        $data = $this->validated($request);
        $status = ReviewStatus::from($data['status']);
        unset($data['status']);

        $review->update($data);
        $service->changeStatus($review, $status, 'admin', (string) $request->user()->id, $request->user()->name);

        return redirect()->route('admin.reviews.index')->with('status', 'Отзыв сохранён.');
    }

    public function status(Request $request, Review $review, ReviewService $service): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]]);
        $changed = $service->changeStatus($review, ReviewStatus::from($data['status']), 'admin', (string) $request->user()->id, $request->user()->name);

        return back()->with('status', $changed ? 'Статус обновлён.' : 'Статус не изменён.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->statusHistory()->delete();
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('status', 'Отзыв удалён.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['nullable', 'string', 'max:32'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_text' => ['required', 'string', 'min:5', 'max:3000'],
            'visit_date' => ['nullable', 'date', 'before_or_equal:today'],
            'locale' => ['required', Rule::in(config('izumrud.locales'))],
            'status' => ['required', Rule::enum(ReviewStatus::class)],
            'is_verified' => ['nullable', 'boolean'],
            'show_masked_phone' => ['nullable', 'boolean'],
        ]);

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = Phone::normalize($data['phone']);
            if (! $phone) {
                throw ValidationException::withMessages(['phone' => 'Некорректный номер телефона.']);
            }
        }

        return [
            ...$data,
            'phone' => $phone,
            'is_verified' => $request->boolean('is_verified'),
            'show_masked_phone' => $request->boolean('show_masked_phone') && $phone !== null,
        ];
    }
}
