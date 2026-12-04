<?php

declare(strict_types=1);

namespace App\Console\Commands\Content;

use App\Jobs\RenderMarkdownJob;
use App\Markdown\MarkdownRenderer;
use App\Models\Article;
use App\Models\Discussion;
use App\Models\Reply;
use App\Models\Thread;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\progress;

#[Description('Rerender body_html for all markdown content (passes each record through the sanitizer).')]
#[Signature('content:rerender
        {--model= : Only rerender a specific model (article|thread|discussion|reply)}
        {--sync : Run the renderer synchronously instead of dispatching to the queue}
        {--limit= : Limit the number of records to rerender}')]
final class RerenderContentCommand extends Command
{
    /**
     * @var array<string, class-string<Model>>
     */
    private const array MODELS = [
        'article' => Article::class,
        'thread' => Thread::class,
        'discussion' => Discussion::class,
        'reply' => Reply::class,
    ];

    public function handle(): int
    {
        $targetModel = $this->option('model');
        $sync = (bool) $this->option('sync');
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        $models = $targetModel !== null
            ? array_filter([self::MODELS[$targetModel] ?? null])
            : array_values(self::MODELS);

        if ($models === []) {
            error('Invalid --model value. Use: '.implode('|', array_keys(self::MODELS)));

            return self::INVALID;
        }

        foreach ($models as $class) {
            $this->renderModel($class, $sync, $limit);
        }

        return self::SUCCESS;
    }

    /**
     * @param  class-string<Model>  $class
     */
    private function renderModel(string $class, bool $sync, ?int $limit): void
    {
        $query = $class::query()->whereNotNull('body');

        if ($limit !== null) {
            $query->limit($limit);
        }

        $total = (clone $query)->count();

        info(sprintf('Rerendering %d records of %s', $total, class_basename($class)));

        if ($total === 0) {
            return;
        }

        $bar = progress(label: class_basename($class), steps: $total);
        $bar->start();

        $renderer = resolve(MarkdownRenderer::class);

        $query->chunkById(200, function ($records) use ($sync, $bar, $renderer): void {
            foreach ($records as $record) {
                if ($sync) {
                    new RenderMarkdownJob($record)->handle($renderer);
                } else {
                    dispatch(new RenderMarkdownJob($record));
                }

                $bar->advance();
            }
        });

        $bar->finish();
    }
}
