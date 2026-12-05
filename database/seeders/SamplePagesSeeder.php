<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Services\Posts\PostLifecycleView;
use App\Services\Posts\Posts;
use App\Support\AdminAccess;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use JobMetric\Media\FileManager;
use JobMetric\Media\Models\Media;
use JobMetric\Post\Models\Post;
use RuntimeException;

/** Add editable bilingual sample pages without overwriting existing content. */
final class SamplePagesSeeder extends Seeder
{
    public function run(?User $actor = null): void
    {
        $actor ??= User::query()->where('status', true)->orderBy('id')->cursor()
            ->first(fn (User $user): bool => app(AdminAccess::class)->allows($user, 'admin.content.pages.manage'));

        if (! $actor) {
            throw new RuntimeException('An active administrator with page management permission is required.');
        }

        DB::transaction(function () use ($actor): void {
            $this->ensure('about-page', 'about-us', [
                'fa' => [
                    'title' => 'درباره ما',
                    'excerpt' => 'معرفی نمونهٔ وب‌سایت و هدف آن.',
                    'paragraphs' => [
                        'این وب‌سایت برای معرفی فعالیت‌ها و انتشار مطالب راه‌اندازی شده است. اینجا می‌توانید داستان شکل‌گیری مجموعه، هدف‌ها و ارزش‌های آن را برای بازدیدکنندگان بنویسید.',
                        'این متن نمونه است و مدیر سایت می‌تواند آن را با معرفی واقعی مجموعه جایگزین کند.',
                    ],
                ],
                'en' => [
                    'title' => 'About us',
                    'excerpt' => 'A sample introduction to the website and its purpose.',
                    'paragraphs' => [
                        'This website provides a place to share your work and publish articles. Use this page to introduce your organization, its story, and what it aims to achieve.',
                        'This is sample copy. The site owner can replace it with the organization’s own introduction.',
                    ],
                ],
            ], $actor);

            $this->ensure('contact-page', 'contact-us', [
                'fa' => [
                    'title' => 'تماس با ما',
                    'excerpt' => 'صفحهٔ نمونه برای معرفی راه‌های ارتباط با وب‌سایت.',
                    'paragraphs' => [
                        'اگر دربارهٔ مطالب سایت پرسش یا پیشنهادی دارید، از راه‌های ارتباط رسمی که در این صفحه درج می‌شوند استفاده کنید.',
                        'این برگه نمونه است. اطلاعات تماس رسمی هنوز به این صفحه اضافه نشده است.',
                    ],
                ],
                'en' => [
                    'title' => 'Contact us',
                    'excerpt' => 'A sample page for the website’s contact information.',
                    'paragraphs' => [
                        'For questions or feedback about the website, use the official contact details once they are listed on this page.',
                        'This is a sample page. Official contact details have not yet been added.',
                    ],
                ],
            ], $actor);
        });
    }

    /**
     * Store a sample page through the standard editor and publication service.
     *
     * @param string $key
     * @param string $slug
     * @param array<string, array{title: string, excerpt: string, paragraphs: list<string>}> $copy
     * @param User $actor
     *
     * @return void
     */
    private function ensure(string $key, string $slug, array $copy, User $actor): void
    {
        if (Post::withTrashed()->where('type', 'page')->where(function ($query) use ($key, $slug): void {
            $query->whereHas('metas', fn ($meta) => $meta->where('key', 'jobic_demo_key')->where('value', $key))
                ->orWhereHas('slugRecord', fn ($record) => $record->where('slug', $slug));
        })->exists()) {
            return;
        }

        $translations = [];
        foreach ($copy as $locale => $fields) {
            $translations[$locale] = [
                'title' => $fields['title'],
                'excerpt' => $fields['excerpt'],
                'content' => ['blocks' => array_map(static fn (string $text, int $index): array => [
                    'id' => 'sample-'.$locale.'-'.$index,
                    'type' => 'paragraph',
                    'data' => ['text' => $text],
                ], $fields['paragraphs'], array_keys($fields['paragraphs']))],
            ];
        }

        $advanced = app(PostLifecycleView::class)->activeDefinition('page') !== null;
        $image = $this->cover($slug);
        $result = app(Posts::class)->save('page', [
            'status' => $advanced ? 'editable' : 'publish',
            'slug' => $slug,
            'comment_status' => false,
            'translation' => $translations,
            'metadata' => ['jobic_demo_key' => $key],
            'media' => ['base' => [(int) $image->id]],
        ], null, $actor);

        if (! $result->ok) {
            throw new RuntimeException('Cannot seed sample page ['.$key.']: '.$result->message);
        }
    }

    /** Import or reuse a bundled sample page cover in the CMS file manager. */
    public function cover(string $name): Media
    {
        $files = app(FileManager::class);
        $folder = Media::query()->where('type', 'c')->whereNull('parent_id')
            ->where('name', 'Jobic')->first() ?? $files->createFolder('Jobic', null);
        $filename = $name.'-cover';
        $existing = Media::query()->where('type', 'f')->where('parent_id', $folder->id)
            ->where('name', $filename)->where('extension', 'webp')->first();

        return $existing ?? $files->upload(
            new UploadedFile(self::coverPath($name), $filename.'.webp', 'image/webp', null, true),
            (int) $folder->id, resolution: 'skip', allowDuplicate: true,
        );
    }

    /** Return the bundled source image for a sample content slug. */
    public static function coverPath(string $slug): string
    {
        return resource_path('demo/sample-pages/'.$slug.'.webp');
    }
}
