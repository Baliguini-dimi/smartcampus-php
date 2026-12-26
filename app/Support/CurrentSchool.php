<?php

namespace App\Support;

use App\Models\School;
use LogicException;

/**
 * The school of the request. Every school-owned model filters on it.
 * Without a school the query fails, instead of returning everybody's data.
 */
class CurrentSchool
{
    private ?School $school = null;

    public function set(?School $school): void
    {
        $this->school = $school;
    }

    public function get(): School
    {
        return $this->school ?? throw new LogicException('No current school.');
    }

    public function id(): int
    {
        return $this->get()->id;
    }

    public function isSet(): bool
    {
        return $this->school !== null;
    }

    /** Works inside another school, then comes back. For the platform, seeders and commands. */
    public function during(School $school, callable $callback): mixed
    {
        $previous = $this->school;
        $this->school = $school;

        try {
            return $callback($school);
        } finally {
            $this->school = $previous;
        }
    }
}
