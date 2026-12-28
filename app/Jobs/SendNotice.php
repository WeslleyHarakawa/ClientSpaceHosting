<?php

namespace App\Jobs;

use App\Models\Notice;
use App\Models\Setting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 60;

    public function __construct(public int $id) {}

    /** @return int[] seconds between attempts */
    public function backoff(): array
    {
        return [60, 600, 3600];
    }

    public function handle(): void
    {
        $notice = Notice::find($this->id);
        if (! $notice || $notice->status === 'sent') {
            return;
        }
        Setting::applyMail();
        Mail::send(['emails.notice', 'emails.notice-text'], ['subject' => $notice->subject] + $notice->body,
            fn ($message) => $message->to($notice->to)->subject($notice->subject));
        $notice->update(['status' => 'sent', 'error' => null]);
    }

    public function failed(?\Throwable $e): void
    {
        Notice::whereKey($this->id)->update(['status' => 'failed', 'error' => mb_substr((string) $e?->getMessage(), 0, 500)]);
    }
}
