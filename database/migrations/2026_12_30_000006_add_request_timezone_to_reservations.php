<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('request_timezone', 64)->nullable()->after('user_id');
        });

        $libraryTimezone = config('app.library_timezone', 'Asia/Dhaka');

        DB::table('reservations')
            ->whereNull('request_timezone')
            ->update(['request_timezone' => $libraryTimezone]);

        DB::table('reservations')
            ->where('status', 'ready')
            ->whereNotNull('notified_at')
            ->get(['id', 'notified_at', 'request_timezone'])
            ->each(function ($reservation) {
                $heldAt = Carbon::parse($reservation->notified_at, config('app.timezone'));
                $deadline = $this->nextClosingTime(
                    $heldAt,
                    $reservation->request_timezone ?: config('app.library_timezone', 'Asia/Dhaka'),
                );

                DB::table('reservations')
                    ->where('id', $reservation->id)
                    ->update(['pickup_deadline' => $deadline->format('Y-m-d H:i:s')]);
            });
    }

    public function down(): void
    {
        DB::table('reservations')
            ->where('status', 'ready')
            ->whereNotNull('notified_at')
            ->get(['id', 'notified_at'])
            ->each(function ($reservation) {
                $deadline = Carbon::parse($reservation->notified_at, config('app.timezone'))->addHours(24);

                DB::table('reservations')
                    ->where('id', $reservation->id)
                    ->update(['pickup_deadline' => $deadline->format('Y-m-d H:i:s')]);
            });

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('request_timezone');
        });
    }

    private function nextClosingTime(Carbon $time, string $timezone): Carbon
    {
        $localTime = $time->copy()->setTimezone($timezone);
        $deadline = $localTime->copy()->setTime(20, 0, 0);

        if ($localTime->greaterThanOrEqualTo($deadline)) {
            $deadline->addDay();
        }

        return $deadline->setTimezone(config('app.timezone'));
    }
};
