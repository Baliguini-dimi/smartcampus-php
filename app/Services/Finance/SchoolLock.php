<?php

namespace App\Services\Finance;

use App\Models\School;
use App\Support\CurrentSchool;

/**
 * Money operations of one school run one after the other: receipt numbers, balances and
 * cash sessions are read only once the school row is held. Call it first inside a transaction.
 */
class SchoolLock
{
    public static function acquire(): void
    {
        School::whereKey(app(CurrentSchool::class)->id())->lockForUpdate()->value('id');
    }
}
