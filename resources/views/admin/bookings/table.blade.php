<div class="mt-4 overflow-x-auto rounded-2xl bg-white ring-1 ring-emerald/10">
    <table class="a-table w-full">
        <thead><tr><th>#</th><th>Имя / телефон</th><th>Даты</th><th>Статус</th><th>Telegram</th><th>Источник</th><th>Получена</th></tr></thead>
        <tbody>
        @forelse ($bookings as $b)
            <tr>
                <td><a class="font-semibold text-emerald underline" href="{{ route('admin.bookings.show', $b) }}">{{ $b->id }}</a></td>
                <td>{{ $b->name }}<br><a href="tel:{{ $b->phone }}" class="text-ink/60">{{ \App\Support\Phone::format($b->phone) }}</a></td>
                <td class="whitespace-nowrap">{{ $b->check_in->format('d.m.Y') }} → {{ $b->check_out->format('d.m.Y') }}<br><span class="text-ink/50">{{ $b->nights() }} ноч.</span></td>
                <td>{{ $b->status->emoji() }} {{ $b->status->label() }}</td>
                <td class="text-ink/70">{{ $b->notification_status->label() }}</td>
                <td class="text-ink/70">{{ $b->source }}</td>
                <td class="whitespace-nowrap text-ink/70">{{ $b->created_at->timezone(config('app.timezone'))->format('d.m.Y H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-ink/50">Заявок пока нет</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
