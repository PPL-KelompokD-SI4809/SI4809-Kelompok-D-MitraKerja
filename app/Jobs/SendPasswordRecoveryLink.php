<?php

namespace App\Jobs;

use App\Services\PasswordRecovery;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPasswordRecoveryLink implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(private string $email)
    {
    }

    public function handle(PasswordRecovery $recovery): void
    {
        $recovery->sendLink($this->email);
    }
}
