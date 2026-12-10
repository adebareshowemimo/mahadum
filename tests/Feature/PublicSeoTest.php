<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Family;
use App\Models\GuideFaq;
use App\Models\GuideVideo;
use App\Models\Language;
use App\Models\Plan;
use App\Models\PublicDocument;
use App\Models\Subscription;
use App\Models\User;
use App\Services\LanguageVoteEligibility;
use App\Services\SignupDiscovery;
use Database\Seeders\GuideLibrarySeeder;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    use RefreshDatabase;

    private string $build;

    protected function setUp(): void
    {
        parent::setUp();
        $this->build = sys_get_temp_dir().'/mahadum-seo-test-'.Str::uuid();
        File::makeDirectory($this->build, recursive: true);
        $shell = '<!doctype html><html><head><title>Old</title><meta name="description" content="Old"></head><body><div id="root"></div></body></html>';
        File::put($this->build.'/shell.html', $shell);
        File::put($this->build.'/families.html', str_replace('<div id="root"></div>', '<main><h1>Families learn together</h1><p>Readable without JavaScript.</p></main>', $shell));
        File::put($this->build.'/spa-routes.json', json_encode(['/register', '/home', '/school/students', '/learn/lessons/:lessonId']));
        File::put($this->build.'/chrome.json', json_encode([
            'header' => '<header>Shared website navigation</header>',
            'footer' => '<footer>Shared website footer</footer>',
            'styles' => ['/assets/website.css'],
            'script' => '/assets/public-chrome.js',
        ]));
        config(['seo.shell' => $this->build.'/shell.html', 'seo.prerender' => $this->build]);
    }

    protected function tearDown(): void
    {
        if (isset($this->build) && str_contains($this->build, '/mahadum-seo-test-')) {
            File::deleteDirectory($this->build);
        }
        parent::tearDown();
    }

    public function test_public_html_has_visible_content_unique_metadata_canonical_and_schema(): void
    {
        $response = $this->get('/families')->assertOk()->assertSee('Readable without JavaScript.')->assertSee('Families learn together');
        $response->assertSee('Nigerian Languages for Families, Home &amp; Abroad | Mahadum360', false)
            ->assertSee('rel="canonical" href="https://mahadum360.com/families"', false)
            ->assertSee('https://mahadum360.com/images/og-cover.jpg', false)
            ->assertDontSee('<title>Old</title>', false);
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $matches);
        $types = array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR)['@type'], $matches[1]);
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
    }

    public function test_all_content_pages_use_built_website_header_footer_and_styles(): void
    {
        PublicDocument::create($this->guide());
        foreach (['/languages', '/learn-igbo', '/learn-yoruba', '/learn-hausa', '/learn-english', '/guides', '/faq', '/guides/greetings', '/vote'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('<header>Shared website navigation</header>', false)
                ->assertSee('<footer>Shared website footer</footer>', false)
                ->assertSee('href="/assets/website.css"', false)
                ->assertSee('src="/assets/public-chrome.js"', false);
        }
    }

    public function test_english_is_only_advertised_when_live_with_a_published_free_lesson(): void
    {
        $english = Language::create(['code' => 'en', 'name' => 'English', 'is_active' => false]);
        $course = Course::create(['language_id' => $english->id, 'title' => 'English', 'status' => 'published', 'is_published' => true]);
        $level = $course->levels()->create(['title' => 'Level 0', 'position' => 0, 'is_free' => true]);
        $level->lessons()->create(['title' => 'Greetings', 'position' => 1, 'published_at' => now()]);

        $this->get('/languages')->assertOk()
            ->assertSee('THREE LANGUAGES')->assertDontSee('Start English free')
            ->assertDontSee('FOUR LANGUAGES')->assertDontSee('and English through short lessons')
            ->assertDontSee('Choose Igbo, Yorùbá, Hausa or English');
        $this->get('/learn-english')->assertOk()->assertSee('English lessons are being prepared')
            ->assertDontSee('Start English free');
        $this->getJson('/api/v1/config')->assertOk()->assertJsonMissing(['code' => 'en']);
        $this->seed(LanguageSeeder::class);
        $this->assertFalse($english->fresh()->is_active);

        $english->update(['is_active' => true]);
        $this->get('/languages')->assertOk()
            ->assertSee('FOUR LANGUAGES')->assertSee('Start English free')
            ->assertSee('/learn-english')
            ->assertSee('Choose Igbo, Yorùbá, Hausa or English');
        $this->get('/learn-english')->assertOk()->assertSee('Start English free')
            ->assertSee('Greetings')->assertSee('rel="canonical" href="https://mahadum360.com/learn-english"', false);
        $this->getJson('/api/v1/config')->assertOk()->assertJsonFragment(['code' => 'en']);

        $level->lessons()->update(['published_at' => null]);
        $this->get('/languages')->assertOk()->assertDontSee('Start English free');
        $this->get('/learn-english')->assertOk()->assertDontSee('Start English free');
    }

    public function test_faq_shows_only_visible_managed_answers(): void
    {
        GuideFaq::create(['question' => 'How do I start?', 'answer' => 'Choose a course.', 'sort_order' => 1, 'is_visible' => true]);
        GuideFaq::create(['question' => 'Hidden question?', 'answer' => 'Do not publish.', 'sort_order' => 2, 'is_visible' => false]);

        $this->get('/faq')->assertOk()->assertSee('How do I start?')->assertSee('Choose a course.')
            ->assertDontSee('Hidden question?')->assertSee('FAQPage')
            ->assertSee('rel="canonical" href="https://mahadum360.com/faq"', false);
    }

    public function test_missing_chrome_build_returns_service_unavailable(): void
    {
        File::delete($this->build.'/chrome.json');
        $this->get('/guides')->assertStatus(503);
    }

    public function test_missing_pages_are_404_and_known_account_routes_are_noindex(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex,follow');
        $this->get('/register')->assertOk()->assertSee('noindex,follow');
        $this->get('/learn/lessons/42')->assertOk()->assertHeader('X-Robots-Tag', 'noindex,follow');
        $this->get('/school/students')->assertOk();
    }

    public function test_editorial_headline_updates_are_escaped_and_shared_with_the_browser(): void
    {
        PublicDocument::where('path', '/families')->update(['heading' => 'Approved family headline <script>']);
        $response = $this->get('/families')->assertOk();
        $response->assertSee('<h1>Approved family headline &lt;script&gt;</h1>', false);
        preg_match('~<script id="public-page-copy" type="application/json">(.*?)</script>~s', $response->getContent(), $matches);
        $copy = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Approved family headline <script>', $copy['/families']['heading']);
    }

    public function test_admin_saved_language_label_heading_and_footer_tagline_appear_on_public_pages(): void
    {
        $this->seedRbac();
        $this->actingAsUser($this->userWithRole('content_owner'));
        $chrome = json_decode(File::get($this->build.'/chrome.json'), true, flags: JSON_THROW_ON_ERROR);
        $chrome['footer'] = '<footer><p data-footer-tagline="true">Old footer</p></footer>';
        File::put($this->build.'/chrome.json', json_encode($chrome));

        $home = PublicDocument::where('path', '/')->firstOrFail();
        $homePayload = $home->toArray();
        $homePayload['content']['footer_tagline'] = 'Connecting Roots, Speaking Home';
        $this->putJson('/api/v1/website/documents/'.$home->id, $homePayload)->assertOk();

        $igbo = PublicDocument::where('path', '/learn-igbo')->firstOrFail();
        $languagePayload = $igbo->toArray();
        $languagePayload['heading'] = 'Learn Igbo online for families and beginners';
        $languagePayload['content']['eyebrow'] = 'MỤTA IGBO';
        $this->putJson('/api/v1/website/documents/'.$igbo->id, $languagePayload)->assertOk();

        $this->get('/learn-igbo')->assertOk()->assertSee('MỤTA IGBO')
            ->assertSee('Learn Igbo online for families and beginners')
            ->assertSee('<p data-footer-tagline="true">Connecting Roots, Speaking Home</p>', false);
        $this->get('/families')->assertOk()->assertSee('"footer_tagline":"Connecting Roots, Speaking Home"', false);
    }

    public function test_canonical_redirect_preserves_path_and_query(): void
    {
        $this->get('http://www.mahadum360.com/families?utm_source=youtube')->assertStatus(301)->assertRedirect('https://mahadum360.com/families?utm_source=youtube');
    }

    public function test_sitemap_is_xml_and_contains_only_public_pages_and_published_guides(): void
    {
        $guide = PublicDocument::create($this->guide());
        PublicDocument::create($this->guide('/guides/draft'));
        PublicDocument::where('path', '/guides/draft')->update(['published' => false]);
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $response->assertSee('https://mahadum360.com'.$guide->path)->assertSee('/learn-hausa')
            ->assertSee('/learn-english')->assertSee('/faq')->assertDontSee('/guides/draft')->assertDontSee('/home');
        $this->get('/guides/draft')->assertNotFound();
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://mahadum360.com/sitemap.xml')->assertSee('Disallow: /school$')->assertDontSee('Disallow: /schools');
        $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function test_language_content_audio_video_and_schema_use_the_same_approved_data(): void
    {
        $document = PublicDocument::where('path', '/learn-hausa')->firstOrFail();
        $document->update(['content' => [
            'language' => 'hausa', 'phrases' => [['text' => 'Sannu', 'meaning' => 'Hello', 'pronunciation' => 'san-nu', 'audio_url' => 'https://mahadum360.com/storage/approved.mp3']],
            'faqs' => [['question' => 'Is it free?', 'answer' => 'Level 0 is free.']], 'levels' => [],
            'videos' => [['youtube_id' => 'abcdefghijk', 'title' => 'Greetings', 'description' => 'An approved lesson.', 'upload_date' => '2026-10-08']],
        ]]);
        $response = $this->get('/learn-hausa')->assertOk()->assertSee('Sannu')->assertSee('preload="none"', false)->assertSee('/register?lang=hausa')->assertSee('data-youtube="abcdefghijk"', false)->assertDontSee('<iframe', false);
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $matches);
        $types = array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR)['@type'], $matches[1]);
        foreach (['Course', 'FAQPage', 'VideoObject'] as $type) {
            $this->assertContains($type, $types);
        }
    }

    public function test_signup_records_one_vote_preferred_language_source_and_conversion_events(): void
    {
        $this->seedRbac();
        $language = Language::create(['code' => 'ha', 'name' => 'Hausa', 'is_active' => true, 'position' => 1]);
        $input = ['first_name' => 'Test', 'last_name' => 'Learner', 'email' => 'seo@test.local', 'phone' => '+2348037771234', 'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'device_name' => 'Test', 'account_type' => 'individual', 'preferred_language' => 'hausa', 'language_vote' => 'Tiv', 'utm_source' => 'youtube', 'utm_medium' => 'social', 'utm_campaign' => 'hausa'];
        $response = $this->postJson('/api/v1/auth/register', $input)->assertCreated();
        $id = $response->json('data.user.id');
        $this->assertDatabaseHas('users', ['id' => $id, 'preferred_language' => 'hausa', 'utm_source' => 'youtube']);
        $this->assertDatabaseHas('learner_profiles', ['user_id' => $id, 'target_language_id' => $language->id]);
        $this->assertDatabaseHas('language_votes', ['user_id' => $id, 'language' => 'Tiv']);
        $input['email'] = 'SEO@TEST.LOCAL';
        $input['phone'] = '+2348037775678';
        $this->postJson('/api/v1/auth/register', $input)->assertUnprocessable();
        $this->assertSame(1, DB::table('language_votes')->count());
        app(SignupDiscovery::class)->firstLesson($id);
        app(SignupDiscovery::class)->firstLesson($id);
        $this->assertSame(1, DB::table('discovery_events')->where('name', 'first_lesson_completed')->count());
        $this->get('/vote')->assertOk()->assertDontSee('1 of 10,000 votes');
        DB::table('users')->where('id', $id)->update(['email_verified_at' => now()]);
        $this->get('/vote')->assertOk()->assertDontSee('1 of 10,000 votes');
        $plan = Plan::create(['code' => 'vote-monthly', 'name' => 'Monthly', 'interval' => 'month', 'price_minor' => 1000]);
        Subscription::create(['subscriber_type' => User::class, 'subscriber_id' => $id, 'plan_id' => $plan->id,
            'method' => 'card', 'status' => 'active', 'started_at' => now(), 'initial_charge_minor' => 1000]);
        $this->get('/vote')->assertOk()->assertSee('1 of 10,000 votes');
    }

    public function test_publishing_is_role_guarded_audited_and_immediately_updates_sitemap(): void
    {
        $this->seedRbac();
        $this->actingAsUser($this->userWithRole('student'));
        $this->postJson('/api/v1/website/documents', $this->guide())->assertForbidden();
        $this->actingAsUser($this->userWithRole('content_owner'));
        $response = $this->postJson('/api/v1/website/documents', $this->guide())->assertCreated();
        $this->get('/guides/greetings')->assertOk()->assertSee('Approved guide text.')->assertSee('Article');
        $this->get('/sitemap.xml')->assertSee('/guides/greetings');
        $this->assertDatabaseHas('audit_logs', ['action' => 'website.document.created']);
        $this->putJson('/api/v1/website/documents/'.$response->json('data.id'), $this->guide())->assertOk();
        $bad = $this->guide();
        $bad['description'] = str_repeat('x', 200);
        $this->putJson('/api/v1/website/documents/'.$response->json('data.id'), $bad)->assertUnprocessable();
        $this->getJson('/api/v1/website/reports')->assertForbidden();
        $this->actingAsUser($this->userWithRole('super_admin'));
        $this->get('/api/v1/website/votes.csv')->assertOk();
    }

    public function test_guide_library_editor_controls_public_visibility_search_and_pagination(): void
    {
        $this->seedRbac();
        $input = ['section' => 'how_to', 'title' => 'Create your family account', 'description' => 'Getting started',
            'language' => null, 'topic' => 'parent_guide', 'source_type' => 'youtube', 'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duration_seconds' => 120, 'sort_order' => 1, 'is_visible' => false];
        $this->actingAsUser($this->userWithRole('student'));
        $this->postJson('/api/v1/website/guide-videos', $input)->assertForbidden();
        $this->actingAsUser($this->userWithRole('content_owner'));
        $this->postJson('/api/v1/website/guide-videos', [...$input, 'youtube_url' => 'https://example.com/video'])->assertUnprocessable();
        $created = $this->postJson('/api/v1/website/guide-videos', $input)->assertCreated();
        $id = $created->json('data.id');
        $this->get('/guides')->assertOk()->assertDontSee('Create your family account');
        $this->postJson('/api/v1/website/guide-videos/'.$id, [...$input, 'is_visible' => true])->assertOk();
        $this->get('/guides')->assertOk()->assertSee('Create your family account')->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ');
        $this->get('/guides?topic=learning')->assertOk()->assertDontSee('Create your family account');
        $this->get('/guides?topic=parent_guide')->assertOk()->assertSee('Create your family account');
        $this->get('/guides?how_search=Getting')->assertOk()->assertSee('Create your family account');
        $this->getJson('/api/v1/website/guide-videos?section=how_to&search=family')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/v1/website/guide-videos?section=how_to&search=missing')->assertOk()->assertJsonPath('total', 0);
        $faq = $this->postJson('/api/v1/website/guide-faqs', ['question' => 'How do I start?', 'answer' => 'Choose a course.', 'sort_order' => 1, 'is_visible' => false])->assertCreated();
        $this->get('/guides')->assertDontSee('How do I start?');
        $this->putJson('/api/v1/website/guide-faqs/'.$faq->json('data.id'), ['question' => 'How do I start?', 'answer' => 'Choose a course.', 'sort_order' => 1, 'is_visible' => true])->assertOk();
        $this->get('/guides')->assertSee('How do I start?');
        $this->assertDatabaseHas('audit_logs', ['action' => 'guide.video.updated']);
        $this->deleteJson('/api/v1/website/guide-videos/'.$id)->assertOk();
        $this->assertDatabaseMissing('guide_videos', ['id' => $id]);
    }

    public function test_guide_video_upload_and_independent_public_pagination(): void
    {
        Storage::fake('public');
        $this->seedRbac();
        $this->actingAsUser($this->userWithRole('content_owner'));
        $created = $this->post('/api/v1/website/guide-videos', [
            'section' => 'sample', 'title' => 'Family words', 'description' => 'A preview', 'language' => 'igbo',
            'source_type' => 'upload', 'file' => UploadedFile::fake()->create('sample.mp4', 10, 'video/mp4'),
            'duration_seconds' => 60, 'sort_order' => 1, 'is_visible' => 1,
        ], ['Accept' => 'application/json'])->assertCreated();
        $path = GuideVideo::findOrFail($created->json('data.id'))->file_path;
        Storage::disk('public')->assertExists($path);
        for ($i = 0; $i < 11; $i++) {
            GuideVideo::create(['section' => 'sample', 'title' => 'Extra '.$i, 'language' => 'igbo', 'source_type' => 'youtube',
                'youtube_id' => 'dQw4w9WgXcQ', 'sort_order' => $i + 2, 'is_visible' => true]);
        }
        $this->get('/guides?language=igbo')->assertOk()->assertSee('Showing 1–9 of 12 videos')->assertSee('sample_page=2');
        $this->get('/guides?language=igbo&sample_page=2')->assertOk()->assertSee('Showing 10–12 of 12 videos');
        $this->get('/guides?language=hausa')->assertOk()->assertDontSee('Family words');
        $this->deleteJson('/api/v1/website/guide-videos/'.$created->json('data.id'))->assertOk();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_guide_playlist_seed_is_repeatable_and_preserves_editor_changes(): void
    {
        $this->seed(GuideLibrarySeeder::class);
        $this->assertDatabaseCount('guide_videos', 48);
        $this->assertDatabaseCount('guide_faqs', 5);
        $this->assertDatabaseMissing('guide_faqs', ['answer' => 'Example answer: Create an account, choose a learner profile, and select a course to begin. Replace this example with approved support copy.']);
        $this->assertSame(['hausa', 'yoruba', 'igbo'], GuideVideo::query()->where('section', 'sample')->orderBy('sort_order')->limit(3)->pluck('language')->all());
        $video = GuideVideo::query()->where('section', 'sample')->where('youtube_id', 'NAC7DVDMGzM')->firstOrFail();
        $video->update(['title' => 'Reviewed Hausa title', 'is_visible' => false]);
        $this->seed(GuideLibrarySeeder::class);
        $this->assertDatabaseCount('guide_videos', 48);
        $this->assertDatabaseCount('guide_faqs', 5);
        $this->assertDatabaseHas('guide_videos', ['id' => $video->id, 'title' => 'Reviewed Hausa title', 'is_visible' => false]);
        $this->get('/guides')->assertOk()->assertSee('Showing 1–9 of 23 videos')->assertSee('How-to videos');
    }

    public function test_production_guide_seed_requires_an_explicit_flag(): void
    {
        $previousEnvironment = app()->environment();
        $previousFlag = getenv('SEED_GUIDE_LIBRARY');

        try {
            putenv('SEED_GUIDE_LIBRARY');
            app()->detectEnvironment(fn () => 'production');
            try {
                (new GuideLibrarySeeder)->run();
                $this->fail('Production guides were seeded without an explicit flag.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('SEED_GUIDE_LIBRARY=1', $exception->getMessage());
            }
            $this->assertDatabaseCount('guide_videos', 0);
            putenv('SEED_GUIDE_LIBRARY=1');
            (new GuideLibrarySeeder)->run();
            $this->assertDatabaseCount('guide_videos', 48);
            $this->assertDatabaseCount('guide_faqs', 5);
        } finally {
            app()->detectEnvironment(fn () => $previousEnvironment);
            putenv($previousFlag === false ? 'SEED_GUIDE_LIBRARY' : "SEED_GUIDE_LIBRARY={$previousFlag}");
        }
    }

    public function test_normal_production_migration_seeds_guides_without_replacing_editor_changes(): void
    {
        $previousEnvironment = app()->environment();
        $migration = require database_path('migrations/2026_11_13_000001_seed_initial_production_guides.php');

        try {
            app()->detectEnvironment(fn () => 'production');
            $migration->up();
            $this->assertDatabaseCount('guide_videos', 48);
            $this->assertDatabaseCount('guide_faqs', 5);
            $video = GuideVideo::query()->firstOrFail();
            $video->update(['title' => 'Reviewed title']);
            $migration->up();
            $this->assertDatabaseCount('guide_videos', 48);
            $this->assertDatabaseHas('guide_videos', ['id' => $video->id, 'title' => 'Reviewed title']);
        } finally {
            app()->detectEnvironment(fn () => $previousEnvironment);
        }
    }

    public function test_language_voting_requires_verified_account_and_prevents_duplicates(): void
    {
        $this->postJson('/api/v1/language-votes', ['language' => 'Tiv'])->assertUnauthorized();
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->actingAsUser($user);
        $this->postJson('/api/v1/language-votes', ['language' => 'Tiv'])->assertForbidden();
        $this->assertDatabaseCount('language_votes', 0);
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->postJson('/api/v1/language-votes', ['language' => 'Invalid'])->assertUnprocessable();
        $this->postJson('/api/v1/language-votes', ['language' => 'Other', 'other_language' => '   '])->assertUnprocessable();
        $this->postJson('/api/v1/language-votes', ['language' => 'Benin'])->assertUnprocessable();
        $this->postJson('/api/v1/language-votes', ['language' => 'Bini'])->assertCreated()->assertJsonPath('counted', false);
        $this->postJson('/api/v1/language-votes', ['language' => 'Tiv'])->assertConflict();
        $this->assertDatabaseCount('language_votes', 1);
    }

    public function test_bini_replaces_benin_and_existing_votes_keep_their_count(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        DB::table('language_votes')->insert([
            'user_id' => $user->id,
            'language' => 'Benin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        (require database_path('migrations/2026_11_03_000005_rename_benin_votes_to_bini.php'))->up();

        $this->assertDatabaseHas('language_votes', ['user_id' => $user->id, 'language' => 'Bini']);
        $plan = Plan::create(['code' => 'bini-monthly', 'name' => 'Monthly', 'interval' => 'month', 'price_minor' => 1000]);
        Subscription::create(['subscriber_type' => User::class, 'subscriber_id' => $user->id, 'plan_id' => $plan->id,
            'method' => 'card', 'status' => 'active', 'started_at' => now(), 'initial_charge_minor' => 1000]);
        $this->get('/vote')->assertOk()->assertSee('Choose Bini')->assertSee('1 of 10,000 votes')->assertDontSee('Choose Benin');
        $this->get('/languages')->assertOk()->assertSee('Bini')->assertDontSee('>Benin<');
        $this->getJson('/api/v1/config')->assertOk()->assertJsonFragment(['Bini']);
        $this->seedRbac();
        $admin = $this->userWithRole('super_admin');
        $this->actingAsUser($admin);
        $this->getJson('/api/v1/website/reports')->assertOk()->assertJsonPath('data.votes.0.language', 'Bini');
        $csv = $this->get('/api/v1/website/votes.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Bini', $csv);
        $this->assertStringNotContainsString('Benin', $csv);
    }

    public function test_vote_tally_report_and_export_use_confirmed_monthly_payments(): void
    {
        $this->seedRbac();
        $monthly = Plan::create(['code' => 'valid-vote-month', 'name' => 'Monthly', 'interval' => 'month', 'price_minor' => 3000]);
        $yearly = Plan::create(['code' => 'invalid-vote-year', 'name' => 'Yearly', 'interval' => 'year', 'price_minor' => 20000]);
        $voters = [];
        foreach (['pending', 'free', 'yearly', 'paid', 'family', 'airtime'] as $kind) {
            $voters[$kind] = User::factory()->create(['email_verified_at' => now()]);
            DB::table('language_votes')->insert(['user_id' => $voters[$kind]->id, 'language' => 'Tiv',
                'created_at' => now(), 'updated_at' => now()]);
        }
        $pending = Subscription::create(['subscriber_type' => User::class, 'subscriber_id' => $voters['pending']->id,
            'plan_id' => $monthly->id, 'method' => 'card', 'status' => 'pending', 'initial_charge_minor' => 3000]);
        Subscription::create(['subscriber_type' => User::class, 'subscriber_id' => $voters['free']->id,
            'plan_id' => $monthly->id, 'method' => 'card', 'status' => 'active', 'started_at' => now(), 'initial_charge_minor' => 0]);
        Subscription::create(['subscriber_type' => User::class, 'subscriber_id' => $voters['yearly']->id,
            'plan_id' => $yearly->id, 'method' => 'card', 'status' => 'active', 'started_at' => now(), 'initial_charge_minor' => 20000]);
        $paid = Subscription::create(['subscriber_type' => User::class, 'subscriber_id' => $voters['paid']->id,
            'plan_id' => $monthly->id, 'method' => 'card', 'status' => 'active', 'started_at' => now(), 'initial_charge_minor' => 3000]);
        $family = Family::create(['owner_user_id' => $voters['family']->id, 'name' => 'Voter family']);
        Subscription::create(['subscriber_type' => Family::class, 'subscriber_id' => $family->id,
            'plan_id' => $monthly->id, 'method' => 'card', 'status' => 'active', 'started_at' => now(), 'initial_charge_minor' => 3000]);
        $airtime = Subscription::create(['subscriber_type' => User::class, 'subscriber_id' => $voters['airtime']->id,
            'plan_id' => $monthly->id, 'method' => 'airtime', 'status' => 'active', 'started_at' => now()]);
        $telco = $airtime->telco()->create(['msisdn' => '08031234567', 'operator' => 'mtn', 'daily_amount_minor' => 100, 'state' => 'active']);
        $telco->attempts()->create(['amount_minor' => 2900, 'result' => 'success', 'attempted_at' => now()]);

        $eligibility = app(LanguageVoteEligibility::class);
        $this->assertSame(2, $eligibility->validVotes()->count());
        $this->assertFalse($eligibility->hasValidVote($voters['pending']->id));
        $this->assertFalse($eligibility->hasValidVote($voters['airtime']->id));
        $this->get('/vote')->assertOk()->assertSee('2 of 10,000 votes')->assertSee('1 Valid Vote = 1 Account Sign-Up + 1-Month Subscription.');
        $admin = $this->userWithRole('super_admin');
        $this->actingAsUser($admin);
        $this->getJson('/api/v1/website/reports')->assertOk()->assertJsonPath('data.votes.0.total', 2);
        $this->assertStringContainsString('Tiv,,2', $this->get('/api/v1/website/votes.csv')->assertOk()->streamedContent());

        $telco->attempts()->create(['amount_minor' => 100, 'result' => 'success', 'attempted_at' => now()]);
        $this->assertSame(3, $eligibility->validVotes()->count());
        $paid->update(['status' => 'refunded']);
        $this->assertSame(2, $eligibility->validVotes()->count());
        $pending->update(['status' => 'active', 'started_at' => now()]);
        $this->assertSame(3, $eligibility->validVotes()->count());

        $buyer = User::factory()->create(['email_verified_at' => now()]);
        Subscription::create(['subscriber_type' => User::class, 'subscriber_id' => $buyer->id,
            'plan_id' => $monthly->id, 'method' => 'card', 'status' => 'active', 'started_at' => now(), 'initial_charge_minor' => 3000]);
        $this->actingAsUser($buyer);
        $this->postJson('/api/v1/language-votes', ['language' => 'Bini'])->assertCreated()->assertJsonPath('counted', true);
    }

    public function test_test_vote_cleanup_requires_exact_vote_and_account_and_preview_does_not_delete(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $voteId = DB::table('language_votes')->insertGetId([
            'user_id' => $user->id,
            'language' => 'Bini',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('language-votes:remove-test', ['vote_id' => $voteId, 'email' => 'wrong@example.test', '--execute' => true])->assertFailed();
        $this->artisan('language-votes:remove-test', ['vote_id' => $voteId, 'email' => $user->email])->assertSuccessful();
        $this->assertDatabaseHas('language_votes', ['id' => $voteId]);
        $this->artisan('language-votes:remove-test', ['vote_id' => $voteId, 'email' => $user->email, '--execute' => true])->assertSuccessful();
        $this->assertDatabaseMissing('language_votes', ['id' => $voteId]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    /** @return array<string, mixed> */
    private function guide(string $path = '/guides/greetings'): array
    {
        return ['path' => $path, 'kind' => 'guide', 'title' => 'Hausa Greetings | Mahadum360', 'description' => 'An approved Hausa guide.', 'heading' => 'Hausa greetings', 'intro' => 'Start with greetings.', 'body' => 'Approved guide text.', 'author' => 'Content team', 'published' => true, 'published_at' => now(), 'content' => ['language' => 'hausa', 'phrases' => [], 'faqs' => [], 'videos' => [], 'levels' => []]];
    }
}
