<?php

declare(strict_types=1);

namespace App\Console\Commands\Content;

use App\Actions\User\BanUserAction;
use App\Console\Commands\Content\Data\AttackerReport;
use App\Models\Article;
use App\Models\Discussion;
use App\Models\Reply;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\table;
use function Laravel\Prompts\warning;

#[Description('Scanne articles/threads/discussions/replies pour liens malveillants vers S3 et liste les users attaquants')]
#[Signature('content:audit-malicious
        {--fix : Nettoie les liens malveillants dans le body (destructif, en transaction)}
        {--ban : Bannit automatiquement les users auteurs de contenu malveillant}
        {--extensions= : Liste CSV des extensions à flagger (override la liste par défaut)}
        {--filenames= : Liste CSV de filenames spécifiques à chercher en plus (ex: pendant un incident)}
        {--domain=laravelcm.s3 : Domaine S3 à surveiller (partial match)}')]
final class AuditMaliciousContentCommand extends Command
{
    /**
     * @var array<int, string>
     */
    private const array DEFAULT_DANGEROUS_EXTENSIONS = [
        'html', 'htm', 'xhtml', 'shtml',
        'svg', 'xml',
        'js', 'wasm', 'jar',
        'php', 'phtml', 'phar',
        'exe', 'dll', 'msi',
        'sh', 'bat', 'cmd', 'ps1', 'vbs',
        'jsp', 'asp', 'aspx',
    ];

    /** @var array<int, class-string<Model>> */
    private const array MODELS = [
        Article::class,
        Thread::class,
        Discussion::class,
        Reply::class,
    ];

    private const string BAN_REASON = 'Upload de contenu malveillant';

    public function handle(): int
    {
        $fix = (bool) $this->option('fix');
        $ban = (bool) $this->option('ban');

        info('🔍 Audit du contenu malveillant — '.now()->toDateTimeString());
        $this->displayAuditConfig();

        $counts = $this->countPolluted();

        if (array_sum($counts) === 0) {
            info('✅ Aucun contenu malveillant détecté dans la base.');

            return self::SUCCESS;
        }

        $this->renderCountsTable($counts);

        $attackers = $this->identifyAttackers();

        $this->renderAttackersTable($attackers);

        if (! $fix && ! $ban) {
            warning('ℹ️  Mode analyse uniquement (dry-run). Relance avec --fix et/ou --ban pour agir.');

            return self::SUCCESS;
        }

        if ($fix) {
            $this->cleanupContent();
        }

        if ($ban) {
            $this->banAttackers($attackers);
        }

        return self::SUCCESS;
    }

    private function suspiciousPattern(): string
    {
        $domain = preg_quote((string) $this->option('domain'), '/');
        $extensions = implode('|', $this->resolveExtensions());

        $pattern = sprintf('(%s\.[^) \s]+\.(%s))', $domain, $extensions);

        $filenames = $this->resolveFilenames();
        if ($filenames !== []) {
            $escaped = array_map(fn (string $name): string => preg_quote($name, '/'), $filenames);
            $pattern .= '|('.implode('|', $escaped).')';
        }

        return $pattern;
    }

    private function cleanupPattern(): string
    {
        return '!?\[[^\]]*\]\(https?://[^)]*('.$this->suspiciousPattern().')[^)]*\)';
    }

    /**
     * @return array<int, string>
     */
    private function resolveExtensions(): array
    {
        $custom = (string) $this->option('extensions');

        if ($custom === '') {
            return self::DEFAULT_DANGEROUS_EXTENSIONS;
        }

        return array_values(array_filter(array_map(mb_trim(...), explode(',', $custom))));
    }

    /**
     * @return array<int, string>
     */
    private function resolveFilenames(): array
    {
        $custom = (string) $this->option('filenames');

        if ($custom === '') {
            return [];
        }

        return array_values(array_filter(array_map(mb_trim(...), explode(',', $custom))));
    }

    private function displayAuditConfig(): void
    {
        $extensions = $this->resolveExtensions();
        $filenames = $this->resolveFilenames();

        $lines = [
            sprintf(' - Domaine surveillé : <info>%s</info>', (string) $this->option('domain')),
            sprintf(' - Extensions flaggées (%d) : <info>%s</info>', count($extensions), implode(', ', $extensions)),
        ];

        if ($filenames !== []) {
            $lines[] = sprintf(' - Filenames spécifiques (%d) : <info>%s</info>', count($filenames), implode(', ', $filenames));
        }

        note(implode(PHP_EOL, $lines));
    }

    /**
     * @return array<string, int>
     */
    private function countPolluted(): array
    {
        $counts = [];

        foreach (self::MODELS as $class) {
            $counts[class_basename($class)] = $this->scopedQuery($class)->count();
        }

        return $counts;
    }

    /**
     * @return Collection<int, AttackerReport>
     */
    private function identifyAttackers(): Collection
    {
        $userIds = collect();

        foreach (self::MODELS as $class) {
            $ids = $this->scopedQuery($class)->pluck('user_id')->filter();
            $userIds = $userIds->merge($ids);
        }

        $uniqueUserIds = $userIds->unique()->values();

        if ($uniqueUserIds->isEmpty()) {
            return collect();
        }

        $users = User::query()
            ->whereIn('id', $uniqueUserIds)
            ->get(['id', 'username', 'email', 'banned_at']);

        return $users
            ->map(function (User $user): AttackerReport {
                $perTable = [];
                $total = 0;

                foreach (self::MODELS as $class) {
                    $count = $this->scopedQuery($class)->where('user_id', $user->id)->count();
                    if ($count > 0) {
                        $perTable[] = class_basename($class).':'.$count;
                        $total += $count;
                    }
                }

                return new AttackerReport(
                    id: $user->id,
                    username: $user->username,
                    email: $user->email,
                    bannedAt: $user->banned_at?->format('Y-m-d'),
                    pollutedCount: $total,
                    tables: implode(', ', $perTable),
                );
            })
            ->sortByDesc('pollutedCount')
            ->values()
            ->toBase();
    }

    private function cleanupContent(): void
    {
        if (! confirm(label: '⚠️  Confirmer le nettoyage destructif des liens malveillants dans le body ?', default: false)) {
            warning('Nettoyage annulé.');

            return;
        }

        info('🧹 Nettoyage en transaction...');

        $detectionPattern = $this->suspiciousPattern();
        $cleanupPattern = $this->cleanupPattern();

        DB::transaction(function () use ($detectionPattern, $cleanupPattern): void {
            foreach (self::MODELS as $class) {
                $table = (new $class)->getTable();

                $affected = DB::update(
                    sprintf("UPDATE %s SET body = regexp_replace(body, ?, '', 'gi'), body_html = NULL, body_rendered_at = NULL WHERE body ~* ?", $table),
                    [$cleanupPattern, $detectionPattern],
                );

                note(sprintf(' - %s: %d lignes mises à jour', class_basename($class), $affected));
            }
        });

        info('✅ Nettoyage effectué. Relancez `php artisan content:rerender` pour régénérer le body_html.');
    }

    /**
     * @param  Collection<int, AttackerReport>  $attackers
     */
    private function banAttackers(Collection $attackers): void
    {
        if ($attackers->isEmpty()) {
            return;
        }

        if (! confirm(label: sprintf('⚠️  Confirmer le bannissement de %d user(s) ?', $attackers->count()), default: false)) {
            warning('Bannissement annulé.');

            return;
        }

        $banner = resolve(BanUserAction::class);
        $skipped = 0;

        foreach ($attackers as $attacker) {
            $user = User::query()->find($attacker->id);

            if (! $user instanceof User) {
                continue;
            }

            if ($user->banned_at !== null) {
                note(sprintf(' - @%s déjà banni, skip', $user->username));
                $skipped++;

                continue;
            }

            $banner->execute($user, self::BAN_REASON);
            note(sprintf(' - @%s banni (user_id=%d)', $user->username, $user->id));
        }

        info(sprintf('✅ %d user(s) banni(s), %d déjà banni(s).', $attackers->count() - $skipped, $skipped));
    }

    /**
     * @param  class-string<Model>  $class
     * @return Builder<Model>
     */
    private function scopedQuery(string $class): Builder
    {
        return $class::query()->whereRaw('body ~* ?', [$this->suspiciousPattern()]);
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function renderCountsTable(array $counts): void
    {
        info('📊 Contenus pollués par table :');

        table(
            headers: ['Table', 'Contenus pollués'],
            rows: collect($counts)
                ->map(fn (int $count, string $table): array => [$table, (string) $count])
                ->values()
                ->all(),
        );
    }

    /**
     * @param  Collection<int, AttackerReport>  $attackers
     */
    private function renderAttackersTable(Collection $attackers): void
    {
        if ($attackers->isEmpty()) {
            return;
        }

        info(sprintf('🎯 %d user(s) identifié(s) comme auteurs :', $attackers->count()));

        table(
            headers: ['ID', 'Username', 'Email', 'Banni', '# pollués', 'Tables'],
            rows: $attackers->map(fn (AttackerReport $a): array => [
                (string) $a->id,
                '@'.$a->username,
                $a->email,
                $a->bannedAt ?? '-',
                (string) $a->pollutedCount,
                $a->tables,
            ])->all(),
        );
    }
}
