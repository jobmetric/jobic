<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Services\Posts\PostLifecycleView;
use App\Services\Posts\Posts;
use App\Services\Taxonomies\TaxonomyEditLocks;
use App\Support\PublicContentUrl;
use Database\Seeders\SamplePagesSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use JobMetric\Post\Models\Post;
use RuntimeException;

/** Seed bilingual editorial content for a sample website about digital work. */
final class DigitalEditorialSeeder extends Seeder
{
    public const SLUGS = [
        'digital-studio', 'editorial-guide', 'practical-ai-workflows',
        'designing-accessible-products', 'privacy-by-default', 'a-calmer-digital-workspace',
        'digital-notes-that-last', 'better-product-feedback',
    ];

    private const PRODUCT_ARTICLES = ['digital-studio', 'designing-accessible-products', 'privacy-by-default', 'better-product-feedback'];

    public function run(User $actor): void
    {
        $entries = [
            'digital-studio' => ['post', [
                'fa' => ['استودیوی دیجیتال', 'ایده‌هایی برای ساخت محصولات دیجیتال روشن‌تر و انسانی‌تر.', 'از مسئله‌های کوچک روزمره شروع می‌کنیم. ابتدا مسیر کاربر را ترسیم می‌کنیم، سپس با نمونه‌ای ساده بررسی می‌کنیم کدام تصمیم‌ها کار را آسان‌تر می‌کنند.', 'موضوعات ما طراحی محصول، کاربرد هوش مصنوعی و عادت‌های کار دیجیتال هستند.'],
                'en' => ['Digital studio', 'Ideas for building clearer, more human digital products.', 'We begin with a small everyday problem. We map the journey and build a simple prototype to learn which decisions make the task easier.', 'Our topics include product design, practical AI, and digital work habits.'],
            ]],
            'editorial-guide' => ['post', [
                'fa' => ['راهنمای تحریریه', 'رویکرد ما به انتخاب موضوع و نوشتن راهنماهای دیجیتال.', 'هر مطلب با یک پرسش مشخص آغاز می‌شود. مثال‌ها را طوری انتخاب می‌کنیم که خواننده بتواند آن‌ها را در کار خودش امتحان کند.', 'وقتی پیشنهاد یک ابزار به شرایط خاصی وابسته است، آن شرایط را در خود مطلب توضیح می‌دهیم.'],
                'en' => ['Editorial guide', 'How we choose topics and write practical digital guides.', 'Each story starts with a specific question. We choose examples that readers can try in their own work.', 'When a tool recommendation depends on particular conditions, we explain those conditions in the article.'],
            ]],
            'practical-ai-workflows' => ['post', [
                'fa' => ['یک گردش کار عملی با هوش مصنوعی', 'از یک کار تکراری شروع کنید و نتیجه را بسنجید.', 'برای جمع‌بندی جلسه، ابتدا قالب خروجی را مشخص کنید: تصمیم‌ها، مسئول هر اقدام و موعد انجام. از ابزار بخواهید فقط از یادداشت‌های تأییدشده استفاده کند.', 'پیش از ارسال، هر تصمیم را با یادداشت اصلی تطبیق دهید. زمان بازبینی را هم اندازه بگیرید تا بدانید استفاده از ابزار چقدر به کارتان کمک کرده است.'],
                'en' => ['A practical AI workflow', 'Start with one repetitive task and measure the result.', 'For a meeting summary, define the output first: decisions, action owners, and deadlines. Ask the tool to work from approved notes.', 'Before sharing, check each decision against the original notes. Track review time so you can see how much the workflow helped.'],
            ]],
            'designing-accessible-products' => ['post', [
                'fa' => ['طراحی محصول برای دسترسی بهتر', 'یک مسیر اصلی را با صفحه‌کلید و در نمایشگر کوچک امتحان کنید.', 'با مسیر ثبت‌نام شروع کنید. بررسی کنید ترتیب حرکت با Tab منطقی باشد و نشانهٔ تمرکز روی همهٔ دکمه‌ها و پیوندها دیده شود.', 'در عرض کم، پیام خطا باید کنار فیلد مربوط بماند. متن پیام هم باید بگوید کاربر برای ادامه چه چیزی را اصلاح کند.'],
                'en' => ['Designing for better access', 'Try one core journey with a keyboard and on a small screen.', 'Start with signup. Check that the Tab order makes sense and that every link and button has a visible focus indicator.', 'On a narrow screen, keep error messages beside their fields. Tell readers what to correct so they can continue.'],
            ]],
            'privacy-by-default' => ['post', [
                'fa' => ['حریم خصوصی از همان فرم اول', 'هر فیلد فرم باید دلیل روشنی برای جمع‌آوری داده داشته باشد.', 'برای هر فیلد بنویسید چه کسی از داده استفاده می‌کند و چه مدت به آن نیاز دارد. این تمرین معمولاً اطلاعات غیرضروری را مشخص می‌کند.', 'توضیح کاربرد داده را همان‌جایی نشان دهید که کاربر آن را وارد می‌کند. این کار تصمیم آگاهانه را آسان‌تر می‌کند.'],
                'en' => ['Privacy starts with the first form', 'Give every form field a clear reason to exist.', 'For each field, write down who uses the data and how long they need it. This often reveals information you can leave out.', 'Explain how the data will be used where the visitor enters it. That makes the choice easier to understand.'],
            ]],
            'a-calmer-digital-workspace' => ['post', [
                'fa' => ['فضای کاری دیجیتال آرام‌تر', 'اعلان‌ها را بر اساس نیاز به اقدام تنظیم کنید.', 'برای یک هفته، اعلان‌هایی را که واقعاً به اقدام فوری منجر می‌شوند یادداشت کنید. اعلان‌های دیگر را به مرور دسته‌ای در زمان مشخص منتقل کنید.', 'برای تحویل کار یک مسیر مشخص داشته باشید: یک محل برای فایل‌ها و یک فهرست برای تصمیم‌ها. معیار موفقیت، زمانی است که تیم برای پیدا کردن اطلاعات صرف می‌کند.'],
                'en' => ['A calmer digital workspace', 'Set notifications according to when you need to act.', 'For one week, note which notifications genuinely need a quick response. Move the others into a scheduled review.', 'Give work one handoff path, with a place for files and a list of decisions. Measure how long teammates spend finding information.'],
            ]],
            'digital-notes-that-last' => ['post', [
                'fa' => ['یادداشت‌های دیجیتال ماندگار', 'یادداشت‌ها را طوری بنویسید که چند هفته بعد هم به کار بیایند.', 'هر یادداشت را با یک پرسش یا تصمیم شروع کنید. تاریخ و پیوند منبع را همان‌جا اضافه کنید تا زمینهٔ بحث برای خوانندهٔ بعدی روشن باشد.', 'در مرور هفتگی، تصمیم‌های مهم را به صفحهٔ همان پروژه منتقل کنید و یادداشت‌های تکراری را کنار بگذارید.'],
                'en' => ['Digital notes that last', 'Write notes that are still useful a few weeks later.', 'Start each note with a question or a decision. Include the date and a source link so the next reader can recover the context.', 'During a weekly review, move key decisions into their project pages and archive duplicate notes.'],
            ]],
            'better-product-feedback' => ['post', [
                'fa' => ['بازخورد بهتر برای محصول دیجیتال', 'رفتار واقعی کاربر را به یک پرسش قابل آزمون تبدیل کنید.', 'هنگام دیدن یک مشکل، هدف کاربر و مرحله‌ای را که در آن متوقف شد ثبت کنید. این جزئیات به تیم کمک می‌کنند اندازهٔ مشکل را دقیق‌تر بسنجد.', 'با یک تغییر کوچک شروع کنید و همان مسیر را دوباره بررسی کنید. زمان انجام کار و محل توقف کاربران را پیش و پس از تغییر مقایسه کنید.'],
                'en' => ['Better feedback for digital products', 'Turn observed behavior into a question your team can test.', 'When you see a problem, note the visitor’s goal and where the journey broke down. These details help your team size the issue accurately.', 'Make one small change and observe the same journey again. Compare completion time and drop-off before and after the change.'],
            ]],
        ];

        DB::transaction(function () use ($actor, $entries): void {
            $this->convertFormerPages();
            $terms = $this->terms();
            foreach ($entries as $slug => [$type, $copy]) {
                $exists = Post::withTrashed()->where('type', $type)->where(function ($query) use ($slug): void {
                    $query->whereHas('metas', fn ($meta) => $meta->where('key', DemoPostsSeeder::MARKER)->where('value', $slug))
                        ->orWhereHas('slugRecord', fn ($record) => $record->where('slug', $slug));
                })->exists();
                if ($exists) {
                    continue;
                }

                $translation = [];
                foreach ($copy as $locale => $fields) {
                    [$title, $excerpt] = $fields;
                    $paragraphs = array_slice($fields, 2);
                    $translation[$locale] = [
                        'title' => $title,
                        'excerpt' => $excerpt,
                        'content' => ['blocks' => array_map(static fn (string $text, int $index): array => [
                            'id' => 'digital-'.$locale.'-'.$index,
                            'type' => 'paragraph',
                            'data' => ['text' => $text],
                        ], $paragraphs, array_keys($paragraphs))],
                    ];
                }

                $advanced = app(PostLifecycleView::class)->activeDefinition($type) !== null;
                $cover = app(SamplePagesSeeder::class)->cover($slug);
                $result = app(Posts::class)->save($type, [
                    'status' => $advanced ? 'editable' : 'publish',
                    'slug' => $slug,
                    'comment_status' => false,
                    'translation' => $translation,
                    'metadata' => [DemoPostsSeeder::MARKER => $slug],
                    'media' => ['base' => [(int) $cover->id]],
                    'taxonomies' => $this->termsFor($slug, $terms),
                ], null, $actor);
                if (! $result->ok) {
                    throw new RuntimeException('Cannot seed digital content ['.$slug.']: '.$result->message);
                }
            }
        });
    }

    /** Create the bilingual category and tags shared by the digital articles. */
    public function terms(): array
    {
        $taxonomies = app(DemoTaxonomiesSeeder::class);
        $category = $taxonomies->ensure('category', 'digital-life-and-work', 'زندگی و کار دیجیتال', 'Digital life and work', 'digital-life-and-work');
        $product = $taxonomies->ensure('tag', 'digital-products', 'محصولات دیجیتال', 'Digital products', 'digital-products');
        $practices = $taxonomies->ensure('tag', 'digital-work-practices', 'روش‌های کار دیجیتال', 'Digital work practices', 'digital-work-practices');

        return [
            'categories' => [(int) $category->id],
            'tags' => ['products' => (int) $product->id, 'practices' => (int) $practices->id],
        ];
    }

    /** Assign only the tag that matches the article's editorial topic. */
    public function termsFor(string $slug, array $terms): array
    {
        $topic = in_array($slug, self::PRODUCT_ARTICLES, true) ? 'products' : 'practices';

        return ['categories' => $terms['categories'], 'tags' => [$terms['tags'][$topic]]];
    }

    /** Reclassify earlier sample pages in place so their content, history and media stay attached. */
    private function convertFormerPages(): void
    {
        $pages = Post::query()->where('type', 'page')
            ->whereHas('metas', fn ($meta) => $meta->where('key', DemoPostsSeeder::MARKER)
                ->whereIn('value', PublicContentUrl::FORMER_EDITORIAL_PAGES))
            ->orderBy('id')->lockForUpdate()->get();
        if ($pages->isEmpty()) {
            return;
        }

        $workflows = app(PostLifecycleView::class);
        if ($workflows->activeDefinition('page') || $workflows->activeDefinition('post')) {
            throw new RuntimeException('Sample pages cannot change type while a publication workflow is active.');
        }

        foreach ($pages as $page) {
            if (app(TaxonomyEditLocks::class)->inspect('posts:page', $page->id)) {
                throw new RuntimeException('A sample page is open for editing.');
            }
            $page->forceFill(['type' => 'post', 'slug' => $page->slug, 'slug_collection' => 'post'])->save();
        }
    }
}
