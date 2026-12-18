<?php

namespace App\Http\Requests\Calendar;

use App\Models\CalendarEvent;
use App\Support\UserTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Adding and editing a personal plan on the calendar. */
class CalendarEventRequest extends FormRequest
{
    private const ALL_DAY_REMINDER_HOUR = '09:00';

    /** A user can only reach their own plans: anyone else's looks like it does not exist (404, before any validation). */
    public function authorize(): bool
    {
        $event = $this->route('event');

        abort_if($event && $event->user_id !== $this->user()->user_id, 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'module' => ['nullable', Rule::in(array_keys(CalendarEvent::MODULES))],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
            'all_day' => ['nullable', 'boolean'],
            'remind_minutes' => ['nullable', 'integer', Rule::in(CalendarEvent::REMINDERS)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array{0: array<string, mixed>, 1: CarbonImmutable} the columns to save and the start in the user's clock */
    public function plan(): array
    {
        $v = $this->validated();
        $tz = UserTime::zone($this);
        $allDay = $this->boolean('all_day');
        $start = UserTime::toUtc($v['date'], $allDay ? self::ALL_DAY_REMINDER_HOUR : ($v['time'] ?? self::ALL_DAY_REMINDER_HOUR), $tz);

        return [[
            'title' => trim($v['title']),
            'module' => $v['module'] ?? 'support',
            'notes' => filled($v['notes'] ?? null) ? trim($v['notes']) : null,
            'start_at' => $start,
            'all_day' => $allDay,
            'remind_minutes' => isset($v['remind_minutes']) && $v['remind_minutes'] !== '' ? (int) $v['remind_minutes'] : null,
            // Scheduling (or moving) a plan that is already in the past must not fire a reminder straight away.
            'reminded_at' => $start->lte(now()) ? now()->utc() : null,
        ], $start->setTimezone($tz)];
    }
}
