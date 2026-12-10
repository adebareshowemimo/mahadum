<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $home = DB::table('public_documents')->where('path', '/')->first();
        if ($home) {
            $content = json_decode($home->content ?: '{}', true, flags: JSON_THROW_ON_ERROR);
            if (blank($content['footer_tagline'] ?? null)) {
                $content['footer_tagline'] = 'Connecting Roots, Speaking Home';
                DB::table('public_documents')->where('id', $home->id)
                    ->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            }
        }

        foreach ([
            'igbo' => ['name' => 'Igbo', 'eyebrow' => 'MỤTA IGBO'],
            'yoruba' => ['name' => 'Yorùbá', 'eyebrow' => 'ÀLÀ YORÙBÁ'],
            'hausa' => ['name' => 'Hausa', 'eyebrow' => 'KÒYI HAUSA'],
        ] as $slug => $copy) {
            $page = DB::table('public_documents')->where('path', '/learn-'.$slug)->first();
            if (! $page) {
                continue;
            }
            $content = json_decode($page->content ?: '{}', true, flags: JSON_THROW_ON_ERROR);
            if (blank($content['eyebrow'] ?? null)) {
                $content['eyebrow'] = $copy['eyebrow'];
            }
            $updates = ['content' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()];
            if ($page->heading === 'Learn '.$copy['name'].' online for kids and beginners') {
                $updates['heading'] = 'Learn '.$copy['name'].' online for families and beginners';
            }
            if ($page->title === 'Learn '.$copy['name'].' Online for Kids & Beginners | Mahadum360') {
                $updates['title'] = 'Learn '.$copy['name'].' Online for Families & Beginners | Mahadum360';
            }
            DB::table('public_documents')->where('id', $page->id)->update($updates);
        }
    }

    public function down(): void
    {
        // Editorial copy is intentionally not reverted after publication.
    }
};
