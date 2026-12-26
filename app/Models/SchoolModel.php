<?php

namespace App\Models;

use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Base of all data owned by one school. DB::table() and validation rules are NOT covered: use App\Support\InSchool. */
abstract class SchoolModel extends Model
{
    protected $guarded = ['id', 'school_id'];

    protected static function booted(): void
    {
        static::addGlobalScope('school', function (Builder $query) {
            $query->where($query->getModel()->getTable().'.school_id', app(CurrentSchool::class)->id());
        });

        static::creating(function (SchoolModel $model) {
            $model->school_id ??= app(CurrentSchool::class)->id();
        });

        static::updating(function (SchoolModel $model) {
            if ($model->isDirty('school_id')) {
                throw new LogicException('A record never changes school.');
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
