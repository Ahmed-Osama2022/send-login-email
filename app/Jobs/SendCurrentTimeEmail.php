<?php

namespace App\Jobs;

use Illuminate\Support\Carbon;
use App\Mail\CurrentTimeMail;
use App\Models\Time;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendCurrentTimeEmail implements ShouldQueue
{
  use Queueable;

  /**
   * How many times the job may be attempted before it is marked as failed.
   */
  public int $tries = 4;

  /**
   * Create a new job instance.
   *
   * Only plain, serialisable data lives here (strings), because the job is
   * stored in the queue and rehydrated by a worker in a separate process.
   */
  public function __construct(
    public string $email,
    public ?string $recipientName,
    public ?Carbon $sentAt = null,
  ) {
    /**
     * Capture the time once, when the job is first created, and store it on the job. Laravel serializes the job's properties into the queue payload, so the same value comes back on every retry, including the 5th.
     */
    /**
     * Runs once, at dispatch
     */
    $this->sentAt = now();

    Time::create([
      'email' => $this->email,
      'time' => $this->sentAt,
      'timezone' => $this->sentAt->timezoneName,
    ]);
  }

  /**
   * Execute the job: persist the timestamp, then send the "current time" mail.
   *
   * now() is resolved here, not at dispatch time, so both the stored row and
   * the delivered email reflect the moment the worker ran. The value is
   * captured once and reused, keeping the record and the email identical.
   */
  public function handle(): void
  {

    Mail::to($this->email)
      ->send(new CurrentTimeMail($this->sentAt, $this->recipientName));

    // echo $this->sentAt . "\n\n"; // TEST:
    // throw new \RuntimeException('Simulated job failure.'); // TEST:
  }

  /**
   * Seconds to wait before each retry attempt.
   *
   * @return array<int, int>
   */
  public function backoff(): array
  {
    return [10, 30, 60];
  }

  /**
   * The time at which the job should timeout and be released back to the queue.
   */
  public function retryUntil(): \DateTimeInterface
  {
    return $this->sentAt->copy()->addMinutes(15);
  }
}
