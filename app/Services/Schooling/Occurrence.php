<?php

namespace App\Services\Schooling;

use App\Models\Room;
use App\Models\TimetableSlot;
use Carbon\CarbonImmutable;

/** One real class on one day. The slot comes with course.subject, course.group and course.teacher loaded. */
final readonly class Occurrence
{
    public const NORMAL = 'normal';

    public const CANCELLED = 'cancelled';

    public const MOVED = 'moved';

    public function __construct(
        public TimetableSlot $slot,
        public CarbonImmutable $date,
        public string $startsAt,
        public string $endsAt,
        public ?Room $room,
        public string $status,
        public CarbonImmutable $originalDate,
        public ?string $reason = null,
    ) {}

    public function isCancelled(): bool
    {
        return $this->status === self::CANCELLED;
    }

    public function overlaps(string $startsAt, string $endsAt): bool
    {
        return $this->startsAt < $endsAt && $startsAt < $this->endsAt;
    }
}
