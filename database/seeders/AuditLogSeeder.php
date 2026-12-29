<?php

namespace Database\Seeders;

use App\Models\ReleaseChange;
use App\Models\TicketOverride;
use App\Models\User;
use App\ReleaseState;
use Illuminate\Database\Seeder;
use Spatie\Activitylog\Models\Activity;

class AuditLogSeeder extends Seeder
{
    private const LOG_NAME = 'sample';

    /**
     * Adds a few sample events to the audit log, enough to fill two pages, for development only.
     */
    public function run(): void
    {
        Activity::query()->where('log_name', self::LOG_NAME)->delete();

        $userId = User::query()->oldest('id')->value('id');
        $user = ['subject_type' => User::class, 'subject_id' => $userId];
        $byUser = ['causer_type' => User::class, 'causer_id' => $userId];
        $ticket = ['subject_type' => TicketOverride::class, ...$byUser];
        $ticketValues = ['system_id' => 'NETH-SAMPLE-13', 'fqdn' => 'fw.example.com', 'organization' => 'Sample company', 'ticket' => 10, 'description' => null];
        $newTicketValues = [...$ticketValues, 'ticket' => 0, 'description' => 'Sample machine 13'];

        // the last ones are the changes of the release now rolling and of the one waiting
        $releaseEvents = ReleaseChange::query()->latest('id')->limit(6)->get()->map(fn (ReleaseChange $change): array => [
            'event' => 'created',
            'subject_type' => ReleaseChange::class,
            'subject_id' => $change->id,
            'attribute_changes' => ['attributes' => $change->only(['release_id', 'snapshot_id', 'state', 'percentage'])],
            'created_at' => $change->created_at,
            ...$change->state === ReleaseState::HELD ? $byUser : [],
        ]);

        collect([
            ['event' => 'password_link_created', 'created_at' => today()->subDays(9)->setTime(9, 0), ...$user],
            ['event' => 'password_changed', 'created_at' => today()->subDays(9)->setTime(9, 5), ...$user, ...$byUser],
            ['event' => 'signed_in', 'created_at' => today()->subDays(9)->setTime(9, 6), ...$byUser],
            ['event' => 'updated', 'created_at' => today()->subDays(9)->setTime(9, 10), ...$user, ...$byUser, 'attribute_changes' => ['attributes' => ['name' => 'Sample name'], 'old' => ['name' => 'Old sample name']]],
            ['event' => 'signed_out', 'created_at' => today()->subDays(9)->setTime(18, 0), ...$byUser],
            ['event' => 'sign_in_failed', 'created_at' => today()->subDays(5)->setTime(9, 0), 'properties' => ['email' => 'sample@example.com']],
            ['event' => 'signed_in', 'created_at' => today()->subDays(5)->setTime(9, 1), ...$byUser],
            ['event' => 'created', 'created_at' => today()->subDays(4)->setTime(11, 0), ...$ticket, 'attribute_changes' => ['attributes' => $ticketValues]],
            ['event' => 'updated', 'created_at' => today()->subDays(3)->setTime(11, 0), ...$ticket, 'attribute_changes' => ['attributes' => $newTicketValues, 'old' => $ticketValues]],
            ['event' => 'deleted', 'created_at' => today()->subDay()->setTime(11, 0), ...$ticket, 'attribute_changes' => ['old' => $newTicketValues]],
            ...$releaseEvents,
        ])->sortBy('created_at')->each(fn (array $event) => Activity::create([
            'log_name' => self::LOG_NAME,
            'description' => $event['event'],
            ...$event,
        ]));
    }
}
