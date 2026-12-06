<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    /**
     * Generate a clean, short, sequential, collision-free code (e.g. INV-0001, PUR-0001, ACP-0001).
     */
    public static function next(string $table, string $column, string $prefix, int $padLength = 4): string
    {
        $nextId = ((int) DB::table($table)->max('id')) + 1;

        do {
            $code = $prefix . '-' . str_pad((string) $nextId, $padLength, '0', STR_PAD_LEFT);
            $exists = DB::table($table)->where($column, $code)->exists();
            $nextId++;
        } while ($exists);

        return $code;
    }
}
