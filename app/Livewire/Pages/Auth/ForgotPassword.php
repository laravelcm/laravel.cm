<?php

declare(strict_types=1);

namespace App\Livewire\Pages\Auth;

use App\Livewire\Traits\RateLimitsByIp;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.base')]
final class ForgotPassword extends Component
{
    use RateLimitsByIp;

    #[Validate('required|string|email')]
    public string $email = '';

    public function sendPasswordResetLink(): void
    {
        $this->validate();

        $this->ensureIpIsNotRateLimited(bucket: 'forgot-password', maxAttempts: 5, decaySeconds: 600, field: 'email');

        Password::sendResetLink($this->only('email'));

        $this->reset('email');

        Flux::toast(text: __(Password::RESET_LINK_SENT), variant: 'success');
    }

    public function render(): View
    {
        return view('livewire.pages.auth.forgot-password')
            ->title(__('pages/auth.forgot.page_title'));
    }
}
