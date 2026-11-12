<?php

declare(strict_types=1);

use App\Jobs\GenerateNewsDigestJob;
use Illuminate\Support\Facades\Schedule;

if (app()->environment('production')) {
    Schedule::command('lcm:post-article-to-twitter')->everyFourHours();
    Schedule::command('lcm:post-article-to-telegram')->everyFourHours();
    Schedule::command('lcm:send-unverified-mails')->weeklyOn(1, '8:00');
    Schedule::command('lcm:notify-pending-articles')->cron('8 0 */2 * *');
    Schedule::command('lcm:delete-old-unverified-users')->daily();
    Schedule::command('sitemap:blog-generate')->dailyAt('01:00');
    Schedule::command('sitemap:discussion-generate')->dailyAt('01:10');
    Schedule::command('sitemap:forum-generate')->dailyAt('01:20');
    Schedule::command('sitemap:generate')->dailyAt('02:00');
    Schedule::command('horizon:snapshot')->everyFiveMinutes();
    Schedule::job(new GenerateNewsDigestJob(
        provider: 'openai',
        model: 'gpt-4.1-mini',
        batchSize: 5,
        sources: array_values(array_filter(config()->array('lcm.news_digest.default_sources'), is_string(...))),
    ))->weeklyOn(5, '08:00');

    Schedule::command('sentinel:scan')->weeklyOn(1, '18:00');
    Schedule::command('sentinel:check-canonicals')->weeklyOn(1, '18:10');
    Schedule::command('sentinel:notify')->weeklyOn(1, '18:30');
    Schedule::command('sentinel:auto-fix')->weeklyOn(1, '19:00');
}
