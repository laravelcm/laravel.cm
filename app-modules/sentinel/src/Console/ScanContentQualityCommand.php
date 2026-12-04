<?php

declare(strict_types=1);

namespace Laravelcm\Sentinel\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Laravelcm\Sentinel\Actions\ScanContentAction;
use Laravelcm\Sentinel\Contracts\Scannable;

use function Laravel\Prompts\info;
use function Laravel\Prompts\note;

#[Description('Scan content for quality issues (broken links, missing https, failed uploads)')]
#[Signature('sentinel:scan')]
final class ScanContentQualityCommand extends Command
{
    public function handle(ScanContentAction $action): int
    {
        $totalIssues = 0;

        /** @var array<int, class-string<Model>> $models */
        $models = config('sentinel.models', []);

        foreach ($models as $modelClass) {
            $name = class_basename($modelClass);

            $modelClass::query()->each(function (Model $model) use ($action, &$totalIssues, $name): void {
                if (! $model instanceof Scannable) {
                    return;
                }

                $issues = $action->execute($model);

                if ($issues !== []) {
                    $totalIssues += count($issues);
                    $key = $model->getKey();
                    note(sprintf('[%s #%s] ', $name, is_scalar($key) ? $key : '').count($issues).' issue(s) detected');
                }
            });

            info($name.' scan complete.');
        }

        info('Total issues detected: '.$totalIssues);

        return self::SUCCESS;
    }
}
