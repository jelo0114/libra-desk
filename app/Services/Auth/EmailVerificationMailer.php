<?php

namespace App\Services\Auth;

use App\Mail\EmailVerificationCode;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class EmailVerificationMailer
{
    public function send(string $recipient, string $recipientName, string $code): void
    {
        if (config('mail.default') !== 'smtp') {
            throw new RuntimeException('The SMTP mailer is not enabled.');
        }

        $smtp = config('mail.mailers.smtp');
        $host = trim((string) ($smtp['host'] ?? ''));
        $fromAddress = trim((string) config('mail.from.address'));

        if (
            $host === ''
            || $fromAddress === ''
            || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
            || (int) ($smtp['port'] ?? 0) < 1
        ) {
            throw new RuntimeException('SMTP host, port, sender, and recipient addresses must be configured.');
        }

        if (
            str_ends_with(strtolower($host), 'gmail.com')
            && (trim((string) ($smtp['username'] ?? '')) === '' || trim((string) ($smtp['password'] ?? '')) === '')
        ) {
            throw new RuntimeException('Gmail SMTP authentication credentials are not configured.');
        }

        Mail::to($recipient)->send(new EmailVerificationCode($recipientName, $code));
    }
}
