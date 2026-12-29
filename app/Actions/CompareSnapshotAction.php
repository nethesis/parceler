<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\FileChange;
use App\Models\Snapshot;
use Illuminate\Support\Collection;

class CompareSnapshotAction
{
    /**
     * Lists the files of the snapshot by path, with what changed from the previous one, including the files it no longer has.
     *
     * @return Collection<int, array{path: string, size: int|null, change: FileChange}>
     */
    public function handle(Snapshot $snapshot, ?Snapshot $previous): Collection
    {
        // the cast decodes the whole JSON at every read
        $manifest = $snapshot->manifest;
        $previousManifest = $previous?->manifest ?? [];

        return collect($manifest)
            ->union($previousManifest)
            ->sortKeys()
            ->map(fn (array $attributes, string $path): array => [
                'path' => $path,
                'size' => $attributes['size'],
                'change' => match (true) {
                    ! isset($manifest[$path]) => FileChange::REMOVED,
                    ! isset($previousManifest[$path]) => FileChange::ADDED,
                    $previousManifest[$path] === $attributes => FileChange::UNCHANGED,
                    default => FileChange::CHANGED,
                },
            ])
            ->values();
    }
}
