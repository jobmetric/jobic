<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Database\Seeder;
use JobMetric\Comment\Models\Comment;
use JobMetric\Comment\Moderation;
use JobMetric\Post\Models\Post;

/** Populate the moderation queue for the optional digital demo. */
final class DemoCommentsSeeder extends Seeder
{
    public function run(User $actor, Moderation $moderation): void
    {
        $samples = [
            ['practical-ai-workflows', 'pending', 'برای شروع، فرایند خلاصه‌کردن جلسه را امتحان کردم. به نظرتان برای مقایسهٔ نتیجه با روش قبلی بهتر است زمان بازبینی تیم را هم ثبت کنیم؟ هر بار که یادداشت‌ها پراکنده بودند، بررسی نتیجه بیشتر از خود خلاصه‌سازی طول کشید.'],
            ['designing-accessible-products', 'approved', 'تست مسیر ثبت‌نام فقط با صفحه‌کلید باعث شد دو مورد از مشکلات دسترس‌پذیری را قبل از انتشار پیدا کنیم.'],
            ['digital-notes-that-last', 'approved', 'Keeping the source link next to a decision has made our weekly reviews much easier.'],
            ['a-calmer-digital-workspace', 'pending', 'آیا برای تیم‌هایی که چند پروژهٔ هم‌زمان دارند، روش جداگانه‌ای برای دسته‌بندی اعلان‌ها پیشنهاد می‌کنید؟'],
            ['better-product-feedback', 'rejected', 'این پیام آزمایشی به موضوع مقاله دربارهٔ بازخورد کاربران مربوط نیست.'],
            ['privacy-by-default', 'spam', 'پیام نمونهٔ تبلیغاتی تکراری برای نمایش وضعیت هرزنامه.'],
            ['about-page', 'pending', 'دوست دارم دربارهٔ نحوهٔ انتخاب موضوع‌ها برای تحریریه بیشتر بدانم.'],
            ['contact-page', 'approved', 'Thanks for making it easy to find the contact information.'],
        ];

        foreach ($samples as [$key, $state, $text]) {
            $post = Post::query()->published()->whereIn('type', ['post', 'page'])
                ->whereHas('metas', fn ($query) => $query->where('key', DemoPostsSeeder::MARKER)->where('value', $key))
                ->first();
            if ($post === null) {
                continue;
            }

            $post->getConnection()->transaction(function () use ($post, $actor, $moderation, $text, $state): void {
                $post->newQuery()->whereKey($post->id)->lockForUpdate()->firstOrFail();
                if (Comment::query()->whereMorphedTo('commentable', $post)->where('text', $text)->exists()) {
                    return;
                }

                $comment = $moderation->submit($post, $text, (int) $actor->id);
                $moderation->changeLocked($comment, $state, (int) $actor->id);
            });
        }
    }
}
