<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Support\ReleaseNote;

function noteAnnouncing(?string $announcement, string $lead = 'Het CMS doet het zware werk.'): ReleaseNote
{
    return new ReleaseNote(
        version: '0.2.0',
        date: CarbonImmutable::parse('2026-12-02'),
        title: 'Je site wordt beter gevonden',
        lead: $lead,
        announcement: $announcement,
        bar: null,
        new: [],
        improved: [],
        fixed: [],
    );
}

it('announces a version by its announcement', function (): void {
    expect(noteAnnouncing('Vier nieuwe werklijsten.')->announcementOrLead())->toBe('Vier nieuwe werklijsten.');
});

it('announces a version without an announcement by its lead', function (): void {
    expect(noteAnnouncing(null)->announcementOrLead())->toBe('Het CMS doet het zware werk.');
});
