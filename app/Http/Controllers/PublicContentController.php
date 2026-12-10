<?php

namespace App\Http\Controllers;

use App\Models\GuideFaq;
use App\Models\GuideVideo;
use App\Models\Language;
use App\Models\Course;
use App\Models\PublicDocument;
use App\Services\PublicSeo;
use App\Services\LanguageVoteEligibility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PublicContentController extends Controller
{
    public function __construct(private PublicSeo $seo) {}

    public function languages(): Response
    {
        $englishAvailable = Language::query()->where('code', 'en')->where('is_active', true)
            ->whereHas('courses', fn ($courses) => $courses->where('is_published', true)
                ->whereHas('levels', fn ($levels) => $levels->where('is_free', true)
                    ->whereHas('lessons', fn ($lessons) => $lessons->whereNotNull('published_at'))))
            ->exists();
        $meta = $this->seo->pages()['/languages'];
        $defaultDescription = json_decode(file_get_contents(base_path('web/src/lib/seo/pages.json')), true, flags: JSON_THROW_ON_ERROR)['/languages']['description'];
        if (! $englishAvailable && $meta['description'] === $defaultDescription) {
            $meta['description'] = 'Choose Igbo, Yorùbá or Hausa. Learn with five-minute lessons, native voices and stories. Start free with Level 0.';
        }

        return $this->page('/languages', 'public.languages', [
            'languages' => $this->languagesList(), 'englishAvailable' => $englishAvailable,
        ], meta: $meta);
    }

    public function language(string $language): Response
    {
        abort_unless(in_array($language, ['igbo', 'yoruba', 'hausa'], true), 404);
        $document = PublicDocument::query()->where('path', '/learn-'.$language)->where('published', true)->firstOrFail();
        $content = $document->content ?? [];
        $schema = [[
            '@context' => 'https://schema.org', '@type' => 'Course', 'name' => $document->heading,
            'description' => $document->description, 'inLanguage' => ['igbo' => 'ig', 'yoruba' => 'yo', 'hausa' => 'ha'][$language],
            'provider' => ['@type' => 'Organization', 'name' => 'Mahadum360', 'sameAs' => PublicSeo::ORIGIN],
            'offers' => ['@type' => 'Offer', 'name' => 'Level 0', 'price' => 0, 'priceCurrency' => 'NGN', 'url' => PublicSeo::ORIGIN.'/register?lang='.$language],
        ]];
        if (! empty($content['faqs'])) {
            $schema[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($faq) => ['@type' => 'Question', 'name' => $faq['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']]], $content['faqs'])];
        }
        foreach ($content['videos'] ?? [] as $video) {
            $schema[] = ['@context' => 'https://schema.org', '@type' => 'VideoObject', 'name' => $video['title'], 'description' => $video['description'], 'uploadDate' => $video['upload_date'], 'thumbnailUrl' => 'https://i.ytimg.com/vi/'.$video['youtube_id'].'/hqdefault.jpg', 'embedUrl' => 'https://www.youtube-nocookie.com/embed/'.$video['youtube_id']];
        }

        return $this->page($document->path, 'public.language', ['document' => $document, 'content' => $content, 'language' => $language, 'languages' => $this->languagesList()], $schema);
    }

    public function english(): Response
    {
        $course = Course::query()->whereHas('language', fn ($q) => $q->where('code', 'en')->where('is_active', true))
            ->where('is_published', true)
            ->whereHas('levels', fn ($q) => $q->where('is_free', true)
                ->whereHas('lessons', fn ($lessons) => $lessons->whereNotNull('published_at')))
            ->with(['levels' => fn ($q) => $q->where('is_free', true)->orderBy('position')
                ->with(['lessons' => fn ($lessons) => $lessons->whereNotNull('published_at')->orderBy('position')])])
            ->first();

        return $this->page('/learn-english', 'public.english', ['course' => $course]);
    }

    public function faq(): Response
    {
        $faqs = GuideFaq::query()->where('is_visible', true)->orderBy('sort_order')->orderBy('id')->get();
        $schema = $faqs->isEmpty() ? [] : [[
            '@context' => 'https://schema.org', '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($faq) => [
                '@type' => 'Question', 'name' => $faq->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->answer],
            ])->all(),
        ]];

        return $this->page('/faq', 'public.faq', ['faqs' => $faqs], $schema);
    }

    public function guides(): Response
    {
        $searchHow = trim((string) request()->query('how_search', ''));
        $searchSample = trim((string) request()->query('sample_search', ''));
        $language = (string) request()->query('language', '');
        $topic = (string) request()->query('topic', '');
        $howTo = GuideVideo::query()->where('section', 'how_to')->where('is_visible', true)
            ->when($searchHow, fn ($q) => $q->where(fn ($search) => $search->where('title', 'like', '%'.mb_substr($searchHow, 0, 100).'%')->orWhere('description', 'like', '%'.mb_substr($searchHow, 0, 100).'%')))
            ->when(in_array($topic, ['getting_started', 'parent_guide', 'learning', 'billing', 'schools'], true), fn ($q) => $q->where('topic', $topic))
            ->orderBy('sort_order')->orderBy('id')->paginate(9, ['*'], 'how_page')->withQueryString();
        $samples = GuideVideo::query()->where('section', 'sample')->where('is_visible', true)
            ->when($searchSample, fn ($q) => $q->where(fn ($search) => $search->where('title', 'like', '%'.mb_substr($searchSample, 0, 100).'%')->orWhere('description', 'like', '%'.mb_substr($searchSample, 0, 100).'%')))
            ->when(in_array($language, ['yoruba', 'igbo', 'hausa', 'english'], true), fn ($q) => $q->where('language', $language))
            ->orderBy('sort_order')->orderBy('id')->paginate(9, ['*'], 'sample_page')->withQueryString();

        return $this->page('/guides', 'public.guides', [
            'guides' => PublicDocument::query()->where('kind', 'guide')->where('published', true)->latest('published_at')->get(),
            'howTo' => $howTo, 'samples' => $samples,
            'faqs' => GuideFaq::query()->where('is_visible', true)->orderBy('sort_order')->orderBy('id')->get(),
            'searchHow' => $searchHow, 'searchSample' => $searchSample, 'language' => $language, 'topic' => $topic,
        ]);
    }

    public function guide(string $slug): Response
    {
        $document = PublicDocument::query()->where('path', '/guides/'.$slug)->where('kind', 'guide')->where('published', true)->firstOrFail();
        $schema = [['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $document->heading, 'description' => $document->description, 'datePublished' => $document->published_at?->toIso8601String(), 'dateModified' => $document->updated_at?->toIso8601String(), 'author' => ['@type' => 'Person', 'name' => $document->author], 'publisher' => $this->seo->organization(), 'mainEntityOfPage' => PublicSeo::ORIGIN.$document->path]];

        return $this->page($document->path, 'public.guide', ['document' => $document, 'content' => $document->content ?? []], $schema, ['title' => $document->title, 'description' => $document->description]);
    }

    public function vote(LanguageVoteEligibility $eligibility): Response
    {
        $counts = $eligibility->validVotes()->select('votes.language', DB::raw('COUNT(*) AS total'))
            ->groupBy('votes.language')->pluck('total', 'votes.language');

        return $this->page('/vote', 'public.vote', ['languages' => config('language-votes.languages'), 'counts' => $counts, 'target' => config('language-votes.target')]);
    }

    public function futureLanguage(string $slug): Response
    {
        $language = collect(config('language-votes.languages'))
            ->first(fn (string $name) => $name !== 'Other' && Str::slug($name) === $slug);
        abort_unless($language, 404);

        return $this->page('/future-languages/'.$slug, 'public.future-language',
            ['language' => $language, 'slug' => $slug], [],
            ['title' => $language.' future language subscription | Mahadum360',
                'description' => 'A one-month ₦5,000 subscription for '.$language.'. The month starts immediately after payment, even while lessons are unavailable.']);
    }

    public function sitemap(): Response
    {
        $urls = [];
        foreach (array_keys($this->seo->pages()) as $path) {
            $document = PublicDocument::query()->where('path', $path)->first();
            $template = config('seo.prerender').'/'.($path === '/' ? 'home' : substr($path, 1)).'.html';
            $urls[] = ['url' => PublicSeo::ORIGIN.$path, 'modified' => $document?->updated_at?->toAtomString() ?? (is_file($template) ? gmdate(DATE_ATOM, filemtime($template)) : null)];
        }
        foreach (PublicDocument::query()->where('kind', 'guide')->where('published', true)->get() as $guide) {
            $urls[] = ['url' => PublicSeo::ORIGIN.$guide->path, 'modified' => $guide->updated_at?->toAtomString()];
        }

        return response()->view('public.sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        // Use the same source that the build publishes for Apache.
        $text = file_get_contents(base_path('web/public/robots.txt'));

        return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(): Response
    {
        return response("# Mahadum360\n\nNigerian language learning for families and schools. Five-minute Igbo, Yorùbá, Hausa and English lessons with native voices and stories. Level 0 is free; paid plans unlock Level 1 and above.\n\n## Pages\n- [Languages](https://mahadum360.com/languages)\n- [Igbo](https://mahadum360.com/learn-igbo)\n- [Yorùbá](https://mahadum360.com/learn-yoruba)\n- [Hausa](https://mahadum360.com/learn-hausa)\n- [English](https://mahadum360.com/learn-english)\n- [FAQ](https://mahadum360.com/faq)\n- [Guides](https://mahadum360.com/guides)\n- [Pricing](https://mahadum360.com/pricing)\n- [Contact](https://mahadum360.com/contact)\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** @return array<string, string> */
    private function languagesList(): array
    {
        return ['hausa' => 'Hausa', 'igbo' => 'Igbo', 'yoruba' => 'Yorùbá'];
    }

    /** @param array<string, mixed> $data
     * @param  array<int, array<string, mixed>>  $schema
     * @param  array{title: string, description: string}|null  $meta
     */
    private function page(string $path, string $view, array $data, array $schema = [], ?array $meta = null): Response
    {
        $meta ??= $this->seo->pages()[$path];
        $chromeFile = config('seo.prerender').'/chrome.json';
        abort_unless(is_file($chromeFile), 503, 'Website assets are being prepared.');
        $chrome = json_decode(file_get_contents($chromeFile), true, flags: JSON_THROW_ON_ERROR);
        $chrome['footer'] = $this->seo->replaceFooterTagline($chrome['footer']);
        $siteDocument = PublicDocument::query()->where('path', $path)->where('published', true)->first();

        return response()->view($view, $data + ['head' => $this->seo->head($path, $meta, $schema), 'chrome' => $chrome, 'siteDocument' => $siteDocument], 200, ['Cache-Control' => 'no-cache', 'Content-Type' => 'text/html; charset=UTF-8']);
    }
}
