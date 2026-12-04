<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Discussion;
use App\Models\Reply;
use App\Models\Thread;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\warning;

#[Description('Remove broken /storage/images/ markdown references from content')]
#[Signature('app:clean-broken-images {--dry-run : Show what would be cleaned without making changes}')]
final class CleanBrokenImageReferences extends Command
{
    /** @var array<class-string<Article|Thread|Discussion|Reply>> */
    private array $models = [
        Article::class,
        Thread::class,
        Discussion::class,
        Reply::class,
    ];

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            warning('Dry-run mode — no changes will be made.');
        }

        $totalCleaned = 0;
        $totalRefs = 0;

        foreach ($this->models as $model) {
            [$cleaned, $refs] = $this->cleanModel($model, $dryRun);
            $totalCleaned += $cleaned;
            $totalRefs += $refs;
        }

        if ($dryRun) {
            info(sprintf('Would clean %d image references in %d records.', $totalRefs, $totalCleaned));
        } else {
            info(sprintf('Cleaned %d image references in %d records.', $totalRefs, $totalCleaned));
        }

        return self::SUCCESS;
    }

    /**
     * @param  class-string<Article|Thread|Discussion|Reply>  $model
     * @return array{int, int}
     */
    private function cleanModel(string $model, bool $dryRun): array
    {
        $name = class_basename($model);
        $records = $model::query()->where('body', 'like', '%/storage/images/%')->get();

        if ($records->isEmpty()) {
            info($name.': no broken references found.');

            return [0, 0];
        }

        $cleaned = 0;
        $totalRefs = 0;

        foreach ($records as $record) {
            $original = $record->body;

            $cleanedBody = (string) preg_replace(
                '/!\[[^\]]*\]\(\s*\/storage\/images\/[^)]+\)\s*/',
                '',
                $original
            );

            preg_match_all('/!\[[^\]]*\]\(\s*\/storage\/images\/[^)]+\)/', $original, $matches);
            $refCount = count($matches[0]);

            if ($cleanedBody !== $original) {
                $totalRefs += $refCount;
                $cleaned++;

                if ($dryRun) {
                    note(sprintf('[%s #%s] %d image(s) would be removed', $name, $record->id, $refCount));
                } else {
                    $record->updateQuietly(['body' => $cleanedBody]);
                    note(sprintf('[%s #%s] %d image(s) removed', $name, $record->id, $refCount));
                }
            }
        }

        info(sprintf('%s: %d references in %d records', $name, $totalRefs, $cleaned).($dryRun ? ' (dry-run)' : ' cleaned'));

        return [$cleaned, $totalRefs];
    }
}
