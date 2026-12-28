<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;
use Spatie\Prometheus\Collectors\Queue\QueueOldestPendingJobCollector;
use Spatie\Prometheus\Facades\Prometheus;

class PrometheusServiceProvider extends ServiceProvider
{
    private const JOBS = ['PullRepository', 'PruneSnapshots', 'StepReleases'];

    /**
     * Register the metrics exported to Prometheus.
     */
    public function register(): void
    {
        Prometheus::addGauge('Job last success')
            ->name('job_last_success_timestamp_seconds')
            ->helpText('When the job last succeeded')
            ->label('name')
            ->value(fn (): array => $this->recorded('job-last-success'));

        Prometheus::addGauge('Job last failure')
            ->name('job_last_failure_timestamp_seconds')
            ->helpText('When the job last failed after all its attempts')
            ->label('name')
            ->value(fn (): array => $this->recorded('job-last-failure'));

        Prometheus::addGauge('Job last duration')
            ->name('job_last_duration_seconds')
            ->helpText('How long the last successful run of the job took')
            ->label('name')
            ->value(fn (): array => $this->recorded('job-last-duration'));

        Prometheus::registerCollectorClasses([QueueOldestPendingJobCollector::class]);
    }

    /**
     * The value recorded for each job, leaving out the ones without any yet.
     *
     * @return array<int, array{float, array<int, string>}>
     */
    private function recorded(string $key): array
    {
        return collect(self::JOBS)
            ->map(fn (string $job): array => [Cache::get("$key-$job"), [$job]])
            ->reject(fn (array $sample): bool => is_null($sample[0]))
            ->values()
            ->all();
    }
}
