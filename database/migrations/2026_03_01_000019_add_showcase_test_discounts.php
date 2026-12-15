<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $admin = DB::table('users')->where('role', 'admin')->first();
        if (! $admin) {
            return;
        }

        $now = now();
        $codes = array_merge(
            ['TEST'],
            array_map(static fn (int $i): string => "TEST{$i}", range(2, 10))
        );

        foreach ($codes as $code) {
            $existing = DB::table('discounts')->where('code', $code)->first();
            $payload = [
                'organizer_id' => $admin->id,
                'event_id' => null,
                'discount_percent' => 20,
                'discount_type' => 'sponsor',
                'is_active' => true,
                'updated_at' => $now,
            ];

            if ($existing) {
                DB::table('discounts')->where('id', $existing->id)->update($payload);
            } else {
                DB::table('discounts')->insert($payload + [
                    'code' => $code,
                    'created_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('discounts')
            ->whereIn('code', array_map(static fn (int $i): string => "TEST{$i}", range(2, 10)))
            ->delete();
    }
};
