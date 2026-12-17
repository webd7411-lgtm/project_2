<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    /**
     * Generate a clean, short, sequential, collision-free code (e.g. INV-0001, PUR-0001, ACP-0001).
     *
     * A dedicated sequence row is locked inside a transaction so do users ek
     * waqt bill banayein to duplicate number nahi banta.
     */
    public static function next(string $table, string $column, string $prefix, int $padLength = 4): string
    {
        $key = $table . '.' . $column;

        return DB::transaction(function () use ($table, $column, $prefix, $padLength, $key) {
            DB::table('code_sequences')->insertOrIgnore([
                'key'         => $key,
                'last_number' => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $row = DB::table('code_sequences')->where('key', $key)->lockForUpdate()->first();

            $nextId = max(
                (int) ($row->last_number ?? 0),
                (int) DB::table($table)->max('id')
            ) + 1;

            do {
                $code = $prefix . '-' . str_pad((string) $nextId, $padLength, '0', STR_PAD_LEFT);
                $exists = DB::table($table)->where($column, $code)->exists();
                $nextId++;
            } while ($exists);

            DB::table('code_sequences')->where('key', $key)->update([
                'last_number' => $nextId - 1,
                'updated_at'  => now(),
            ]);

            return $code;
        });
    }
}
