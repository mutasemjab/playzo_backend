<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class VerificationCode extends Mailable
{
    public function __construct(public string $code, public string $purpose)
    {
    }

    public function build(): self
    {
        return $this->subject(__('access.'.$this->purpose))->view('emails.verification');
    }
}
