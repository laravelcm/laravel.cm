<?php

declare(strict_types=1);

use App\Models\Article;
use App\Models\Discussion;
use App\Models\Reply;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Support\Str;

const SCRIPT_BREAKOUT = '</script><script>alert(1)</script>';

/**
 * @return array<string, mixed>
 */
function jsonLdEntity(string $html): array
{
    $json = Str::between($html, '<script type="application/ld+json">', '</script>');

    return json_decode($json, true, flags: JSON_THROW_ON_ERROR)['@graph'][0];
}

describe('JSON-LD schema components', function (): void {
    it('does not let an article title close the script tag', function (): void {
        $article = Article::factory()->create(['title' => SCRIPT_BREAKOUT]);

        $html = (string) $this->blade('<x-schema.article :$article />', ['article' => $article]);

        expect(mb_substr_count($html, '</script>'))->toBe(1)
            ->and(jsonLdEntity($html)['headline'])->toBe(SCRIPT_BREAKOUT);
    });

    it('does not let a discussion title or a commenter name close the script tag', function (): void {
        $discussion = Discussion::factory()->create(['title' => SCRIPT_BREAKOUT]);
        $comment = Reply::factory()->create([
            'user_id' => User::factory()->create(['name' => SCRIPT_BREAKOUT])->id,
        ]);
        $comment->to($discussion);
        $comment->save();

        $html = (string) $this->blade('<x-schema.discussion :$discussion />', ['discussion' => $discussion]);

        expect(mb_substr_count($html, '</script>'))->toBe(1)
            ->and(jsonLdEntity($html)['headline'])->toBe(SCRIPT_BREAKOUT)
            ->and(jsonLdEntity($html)['comment'][0]['author']['name'])->toBe(SCRIPT_BREAKOUT);
    });

    it('does not let a thread title or an answerer name close the script tag', function (): void {
        $thread = Thread::factory()->create(['title' => SCRIPT_BREAKOUT]);
        $answer = Reply::factory()->create([
            'user_id' => User::factory()->create(['name' => SCRIPT_BREAKOUT])->id,
        ]);
        $answer->to($thread);
        $answer->save();

        $html = (string) $this->blade('<x-schema.qa-page :$thread />', ['thread' => $thread]);

        expect(mb_substr_count($html, '</script>'))->toBe(1)
            ->and(jsonLdEntity($html)['mainEntity']['name'])->toBe(SCRIPT_BREAKOUT)
            ->and(jsonLdEntity($html)['mainEntity']['suggestedAnswer'][0]['author']['name'])->toBe(SCRIPT_BREAKOUT);
    });
});
