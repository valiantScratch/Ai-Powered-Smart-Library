<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $bookIds = DB::table('reservations')
            ->where('status', 'waiting')
            ->distinct()
            ->orderBy('book_id')
            ->pluck('book_id');

        foreach ($bookIds as $bookId) {
            $reservationIds = DB::table('reservations')
                ->where('book_id', $bookId)
                ->where('status', 'waiting')
                ->orderBy('created_at')
                ->orderBy('id')
                ->pluck('id');

            foreach ($reservationIds as $index => $reservationId) {
                DB::table('reservations')
                    ->where('id', $reservationId)
                    ->update(['queue_position' => $index + 1]);
            }
        }
    }

    public function down(): void
    {
        DB::table('reservations')
            ->where('status', 'waiting')
            ->update(['queue_position' => null]);
    }
};
