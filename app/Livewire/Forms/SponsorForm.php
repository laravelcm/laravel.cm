<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Enums\PaymentType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Form;
use NotchPay\NotchPay;
use NotchPay\Payment;
use Throwable;
use UnexpectedValueException;

final class SponsorForm extends Form
{
    #[Validate('required|email')]
    public ?string $email = null;

    #[Validate('required|min:5|max:75')]
    public ?string $name = null;

    #[Validate('required')]
    public string $profile = 'developer';

    #[Validate('nullable|url')]
    public ?string $website = null;

    #[Validate('required')]
    public string $currency = 'xaf';

    #[Validate('required|integer|min:1')]
    public ?int $amount = null;

    public function setUser(?User $user): void
    {
        if ($user instanceof User) {
            $this->name = $user->name;
            $this->email = $user->email;
            $this->website = $user->website;
        }
    }

    public function support(): string
    {
        /** @var string $apiKey */
        $apiKey = config('lcm.notch-pay-public-token');
        NotchPay::setApiKey(apiKey: $apiKey);
        /** @var string $supportEmail */
        $supportEmail = config('lcm.support_email');

        /** @var User $user */
        $user = Auth::check()
            ? Auth::user()
            : User::findByEmailAddress($supportEmail);

        $transaction = Transaction::query()->create([
            'amount' => $this->amount,
            'status' => TransactionStatus::PENDING,
            'transaction_reference' => '',
            'user_id' => $user->id,
            'fees' => 0,
            'type' => TransactionType::ONETIME,
        ]);

        try {
            $payment = fluent(Payment::initialize([
                'amount' => $this->amount,
                'email' => $this->email,
                'name' => $this->name,
                'currency' => $this->currency,
                'reference' => $transaction->id,
                'callback' => route('notchpay-callback'),
                'description' => __('Soutien de la communauté Laravel & PHP Cameroun.'),
            ]));

            $transaction->update([
                'transaction_reference' => $payment->get('transaction.reference'),
                'status' => $payment->get('transaction.status'),
                'fees' => $payment->get('transaction.fees.fee', 0),
                'metadata' => [
                    'currency' => $payment->get('transaction.currency'),
                    'reference' => $payment->get('transaction.reference'),
                    'merchant' => [
                        'reference' => $payment->get('transaction.merchant_reference'),
                        'customer' => $payment->get('transaction.customer'),
                        'name' => $this->name,
                        'email' => $this->email,
                        'laravel_cm_id' => Auth::id(),
                        'profile' => $this->profile,
                    ],
                    'initiated_at' => $payment->get('transaction.created_at'),
                    'description' => $payment->get('transaction.description'),
                    'for' => PaymentType::SPONSORING->value,
                ],
            ]);

            $authorizationUrl = $payment->get('authorization_url');

            throw_unless(
                is_string($authorizationUrl) && $authorizationUrl !== '',
                UnexpectedValueException::class,
                'NotchPay returned no authorization url.',
            );

            return $authorizationUrl;
        } catch (Throwable $throwable) {
            $transaction->update(['status' => TransactionStatus::Failed]);

            throw $throwable;
        }
    }
}
