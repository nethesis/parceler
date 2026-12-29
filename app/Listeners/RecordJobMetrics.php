<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Listeners;

use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps when each job last succeeded and failed, PrometheusServiceProvider exports them.
 */
class RecordJobMetrics
{
    public function handleProcessed(JobProcessed $event): void
    {
        $this->succeeded(class_basename($event->job->resolveName()), $event->duration / 1000);
    }

    /**
     * Only the last attempt counts, the ones before it are retried.
     */
    public function handleFailed(JobFailed $event): void
    {
        $this->failed(class_basename($event->job->resolveName()));
    }

    /**
     * The release step runs in the scheduler, not in the queue. The name is the one given in routes/console.php.
     */
    public function handleScheduledTask(ScheduledTaskFinished $event): void
    {
        if ($event->task->description !== 'Step Releases') {
            return;
        }
        if ($event->task->exitCode === 0) {
            $this->succeeded('StepReleases', $event->runtime);
        } else {
            $this->failed('StepReleases');
        }
    }

    private function succeeded(string $job, float $seconds): void
    {
        Cache::forever("job-last-success-$job", now()->getTimestamp());
        Cache::forever("job-last-duration-$job", $seconds);
    }

    private function failed(string $job): void
    {
        Cache::forever("job-last-failure-$job", now()->getTimestamp());
    }
}
