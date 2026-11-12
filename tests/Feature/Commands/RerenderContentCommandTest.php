<?php

declare(strict_types=1);

use App\Console\Commands\Content\RerenderContentCommand;
use App\Models\Article;

it('succeeds when the model has no records to rerender', function (): void {
    $this->artisan(RerenderContentCommand::class, ['--model' => 'article', '--sync' => true])
        ->assertSuccessful();
});

it('rerenders the body of each record synchronously', function (): void {
    $article = Article::factory()->create(['body' => '**bold**']);

    $this->artisan(RerenderContentCommand::class, ['--model' => 'article', '--sync' => true])
        ->assertSuccessful();

    expect($article->refresh()->body_rendered_at)->not->toBeNull();
});
