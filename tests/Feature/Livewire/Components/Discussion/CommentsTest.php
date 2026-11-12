<?php

declare(strict_types=1);

use App\Livewire\Components\Discussion\Comments;
use App\Models\Discussion;
use App\Models\Reply;
use Livewire\Livewire;

describe(Comments::class, function (): void {
    it('does not let an unverified user comment', function (): void {
        $this->login(['email_verified_at' => null]);

        Livewire::test(Comments::class, ['discussion' => Discussion::factory()->create()])
            ->set('body', 'My first comment')
            ->call('save');

        expect(Reply::query()->count())->toBe(0);
    });

    it('rejects an oversized comment', function (): void {
        $this->login();

        Livewire::test(Comments::class, ['discussion' => Discussion::factory()->create()])
            ->set('body', str_repeat('a', 20001))
            ->call('save')
            ->assertHasErrors(['body' => 'max']);
    });
});
