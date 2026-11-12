<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Article\SaveAiGeneratedArticlesAction;
use App\Ai\Agents\NewsWriter;
use App\Models\Article;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;
use Throwable;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;
use function Laravel\Prompts\warning;

#[Description('Crawl configured tech sources and generate weekly news articles for editorial review')]
#[Signature('ai:news-digest
        {--dry-run : Preview generated articles without saving to database}
        {--batch=4 : Number of sources to process per pass}
        {--timeout=300 : Timeout in seconds per batch}
        {--delay=60 : Delay in seconds between batches to avoid rate limiting}
        {--provider=anthropic : AI provider (anthropic, openai)}
        {--model=claude-haiku-4-5-20251001 : AI model to use}')]
final class GenerateNewsArticle extends Command
{
    public function handle(): int
    {
        $batchSize = (int) $this->option('batch');
        $timeout = (int) $this->option('timeout');
        $delay = (int) $this->option('delay');
        $provider = Lab::from((string) $this->option('provider'));
        $model = (string) $this->option('model');
        $batches = array_chunk($this->sources(), max(1, $batchSize));
        $totalSources = count($this->sources());
        $today = Date::now()->translatedFormat('l j F Y');

        info(sprintf('Veille hebdomadaire — %d sources en ', $totalSources).count($batches).' passes');
        note(sprintf('Provider: %s | Modèle: %s | Batch: %d | Timeout: %ds | Délai: %ds', $provider->value, $model, $batchSize, $timeout, $delay));

        $allArticles = [];

        $totalBatches = count($batches);
        $isFirstBatch = true;

        foreach ($batches as $batchIndex => $batchSources) {
            $batchNumber = $batchIndex + 1;

            if (! $isFirstBatch && $delay > 0) {
                spin(
                    callback: fn (): int => sleep($delay),
                    message: sprintf('Pause de %ds avant la passe suivante (rate limit)...', $delay)
                );
            }

            note(implode(PHP_EOL, [
                sprintf('Passe %d/%d : %d sources', $batchNumber, $totalBatches, count($batchSources)),
                ...array_map(fn (string $source): string => sprintf('  <fg=gray>→ %s</>', $source), $batchSources),
            ]));

            $prompt = NewsWriter::buildPrompt($batchSources, $today);
            $startTime = microtime(true);

            try {
                [$responseText, $fetchedSources] = spin(
                    callback: fn (): array => $this->consumeStream(NewsWriter::make()->stream(
                        $prompt,
                        provider: $provider,
                        model: $model,
                        timeout: $timeout,
                    )),
                    message: sprintf('Passe %d/%d en cours...', $batchNumber, $totalBatches),
                );

                $elapsed = (int) round(microtime(true) - $startTime);

                if ($fetchedSources !== []) {
                    table(headers: ['Source', 'Statut'], rows: $fetchedSources);
                }

                $batchArticles = NewsWriter::parseResponse($responseText);

                if ($batchArticles !== []) {
                    $batchArticles
                        |> count(...)
                        |> (fn (int $count): string => sprintf('Résultat : %d article(s) trouvé(s) (%ds)', $count, $elapsed))
                        |> info(...);
                    array_push($allArticles, ...$batchArticles);
                } else {
                    warning(sprintf('Résultat : Rien de nouveau (%ds)', $elapsed));
                }
            } catch (Throwable $e) {
                $elapsed = (int) round(microtime(true) - $startTime);
                $message = mb_substr($e->getMessage(), 0, 120);
                error(sprintf('Erreur : %s (%ds)', $message, $elapsed));
            }

            $isFirstBatch = false;
        }

        if (blank($allArticles)) {
            warning('Aucun article généré cette semaine.');

            return self::SUCCESS;
        }

        info(count($allArticles).' article(s) généré(s) au total');

        if ($this->option('dry-run')) {
            return $this->previewArticles($allArticles);
        }

        return $this->saveArticles($allArticles);
    }

    /**
     * @return list<string>
     */
    private function sources(): array
    {
        /** @var list<string> */
        return config('lcm.news_digest.default_sources', []);
    }

    /**
     * @return array{string, list<array{string, string}>}
     */
    private function consumeStream(StreamableAgentResponse $stream): array
    {
        $responseText = '';
        $pendingUrls = [];
        $fetchedSources = [];

        foreach ($stream as $event) {
            if ($event instanceof ToolCall) {
                $url = $event->toolCall->arguments['url'] ?? null;
                $pendingUrls[] = is_string($url) ? $url : 'unknown';
            } elseif ($event instanceof ToolResult) {
                $fetchedSources[] = [
                    array_shift($pendingUrls) ?? 'unknown',
                    $event->successful ? '<fg=green;options=bold>DONE</>' : '<fg=red>FAILED</>',
                ];
            } elseif ($event instanceof TextDelta) {
                $responseText .= $event->delta;
            }
        }

        return [$responseText, $fetchedSources];
    }

    /**
     * @param  list<array{title: string, body: string, tags?: list<string>}>  $articles
     */
    private function previewArticles(array $articles): int
    {
        foreach ($articles as $i => $article) {
            note(sprintf('Article #%d : %s', $i + 1, $article['title']).PHP_EOL.PHP_EOL.'  '.mb_substr($article['body'], 0, 500).'...');
        }

        info('Dry run terminé — aucun article sauvegardé.');

        return self::SUCCESS;
    }

    /**
     * @param  list<array{title: string, body: string, tags?: list<string>}>  $articles
     */
    private function saveArticles(array $articles): int
    {
        info('Sauvegarde des articles...');

        $saved = resolve(SaveAiGeneratedArticlesAction::class)->execute(
            $articles,
            function (Article $post): void {
                note(sprintf('%s : <fg=yellow>En attente de validation</>', $post->title));
            },
        );

        info(count($saved).' article(s) soumis pour validation éditoriale.');

        return self::SUCCESS;
    }
}
