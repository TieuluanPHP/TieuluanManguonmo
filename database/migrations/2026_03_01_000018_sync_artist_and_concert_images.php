<?php

use Database\Seeders\DemoEventsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('artists')->exists() && ! DB::table('events')->exists()) {
            return;
        }

        $catalog = DemoEventsSeeder::artistCatalog();
        $artistIds = [];
        $now = now();

        foreach ($catalog as $key => $info) {
            $existing = DB::table('artists')->where('name', $info['name'])->first();
            if ($existing) {
                if (
                    empty($existing->image)
                    || str_starts_with((string) $existing->image, 'http')
                    || str_starts_with((string) $existing->image, 'images/')
                ) {
                    DB::table('artists')->where('id', $existing->id)->update([
                        'bio' => $info['bio'],
                        'image' => $info['image'],
                        'updated_at' => $now,
                    ]);
                }
                $artistIds[$key] = $existing->id;
            } else {
                $artistIds[$key] = DB::table('artists')->insertGetId([
                    'name' => $info['name'],
                    'bio' => $info['bio'],
                    'image' => $info['image'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach (DemoEventsSeeder::eventArtistMapping() as $slug => $artistKey) {
            $event = DB::table('events')->where('slug', $slug)->first();
            if (! $event || ! isset($catalog[$artistKey], $artistIds[$artistKey])) {
                continue;
            }

            if (
                empty($event->poster_image)
                || str_starts_with((string) $event->poster_image, 'http')
                || str_starts_with((string) $event->poster_image, 'images/')
            ) {
                DB::table('events')->where('id', $event->id)->update([
                    'artist_id' => $artistIds[$artistKey],
                    'poster_image' => $catalog[$artistKey]['concert_poster'],
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Local asset path sync does not destructively remove seeded artists or event posters.
    }
};
