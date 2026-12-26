<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tables of a school. Composite keys make the database itself refuse a link between two schools. */
class SchoolBlueprint
{
    public static function create(string $name, callable $columns): void
    {
        Schema::create($name, function (Blueprint $table) use ($columns) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->unique(['school_id', 'id']);
            $columns($table);
            $table->timestamps();
        });
    }

    public static function link(Blueprint $table, string $column, string $on, bool $nullable = false): void
    {
        $table->unsignedBigInteger($column)->nullable($nullable);
        $table->foreign(['school_id', $column])->references(['school_id', 'id'])->on($on)->restrictOnDelete();
        $table->index($column);
    }
}
