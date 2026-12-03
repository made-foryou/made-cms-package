<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Made\CmsPackage\Access\Data\UpdateMail;
use Made\CmsPackage\Access\Notifications\SiteUpdatedNotification;
use Made\CmsPackage\Support\ReleaseNote;
use Made\CmsPackage\Support\ReleaseNoteItem;

beforeEach(function (): void {
    config(['mail.from' => ['address' => 'website@example.com', 'name' => 'TTV Merwestad']]);
});

/**
 * @param  list<ReleaseNoteItem>|null  $new
 * @param  list<string>  $improved
 */
function updateNote(?array $new = null, array $improved = ['Het menu is sneller.', 'Een link volgt zijn pagina.'], ?string $announcement = 'Je ziet voortaan zelf wat er nieuw is.', string $version = '0.3.0'): ReleaseNote
{
    return new ReleaseNote(
        version: $version,
        date: CarbonImmutable::parse('2027-01-12'),
        title: 'Je ziet zelf wat er nieuw is',
        lead: 'Vanaf nu vertelt het CMS je na elke update wat er veranderd is.',
        announcement: $announcement,
        bar: null,
        new: $new ?? [
            new ReleaseNoteItem('Wat is er nieuw', 'Na elke update zie je één keer wat er veranderd is.', 'whats-new'),
            new ReleaseNoteItem('Accountmenu', 'Rechtsboven op elk scherm.', null),
        ],
        improved: $improved,
        fixed: ['Het menu bleef staan.'],
    );
}

function siteUpdated(?ReleaseNote $news = null, ?string $firstName = 'Menno', string $version = '0.3.0'): SiteUpdatedNotification
{
    return new SiteUpdatedNotification(
        mail: new UpdateMail('eigenaar@example.com', $firstName, $version, $news ?? updateNote()),
        site: 'TTV Merwestad',
        host: 'ttvmerwestad.nl',
        url: 'https://ttvmerwestad.nl/made-cms/whats-new',
    );
}

function updateMailHtml(SiteUpdatedNotification $notification): string
{
    return (string) $notification->toMail(new AnonymousNotifiable)->render();
}

function updateMailText(SiteUpdatedNotification $notification): string
{
    /** @var MailMessage $mail */
    $mail = $notification->toMail(new AnonymousNotifiable);

    return view($mail->view['text'], $mail->data())->render();
}

it('says in the subject which site was updated to which version, from the address of the site', function (): void {
    $mail = siteUpdated()->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Made CMS op TTV Merwestad is bijgewerkt naar 0.3.0')
        ->and($mail->from)->toBe(['website@example.com', 'Made CMS']);
});

it('renders the mail of the design: domain, greeting, heading and the card of the version', function (): void {
    $html = updateMailHtml(siteUpdated());

    expect($html)->toContain('ttvmerwestad.nl')
        ->toContain('Hoi Menno,')
        ->toContain('Made CMS op TTV Merwestad is bijgewerkt naar versie 0.3.0.')
        ->toContain('Versie 0.3.0')
        ->toContain('Je ziet zelf wat er nieuw is')
        ->toContain('Vanaf nu vertelt het CMS je na elke update wat er veranderd is.')
        ->toContain('Nieuw')
        ->toContain('Wat is er nieuw:</strong> Na elke update zie je één keer wat er veranderd is.')
        ->toContain('Accountmenu:</strong> Rechtsboven op elk scherm.')
        ->toContain('En 2 verbeteringen.')
        ->not->toContain('Het menu is sneller.')
        ->not->toContain('Het menu bleef staan.');
});

it('opens with the announcement of the version in the inbox, else with its paragraph', function (?string $announcement, string $preheader): void {
    expect(updateMailHtml(siteUpdated(updateNote(announcement: $announcement))))->toContain('mso-hide: all;">'.$preheader.'</div>');
})->with([
    'announcement' => ['Je ziet voortaan zelf wat er nieuw is.', 'Je ziet voortaan zelf wat er nieuw is.'],
    'paragraph' => [null, 'Vanaf nu vertelt het CMS je na elke update wat er veranderd is.'],
]);

it('greets without a name', function (): void {
    expect(updateMailHtml(siteUpdated(firstName: null)))->toContain('Hoi,')->not->toContain('Hoi Menno');
});

it('counts the improvements in one line, without And when there is nothing new', function (array $new, array $improved, ?string $line): void {
    $html = updateMailHtml(siteUpdated(updateNote(new: $new, improved: $improved)));

    $line === null
        ? expect($html)->not->toContain('verbetering')
        : expect($html)->toContain($line);
})->with([
    'one after new' => [[new ReleaseNoteItem('Accountmenu', '', null)], ['Sneller.'], 'En 1 verbetering.'],
    'none after new' => [[new ReleaseNoteItem('Accountmenu', '', null)], [], null],
    'only improvements' => [[], ['Sneller.', 'Beter.'], '>2 verbeteringen.'],
]);

it('leaves out the heading Nieuw for a version that only improves', function (): void {
    expect(updateMailHtml(siteUpdated(updateNote(new: []))))->not->toContain('>Nieuw<');
});

it('writes a new item without a text as its title alone', function (): void {
    expect(updateMailHtml(siteUpdated(updateNote(new: [new ReleaseNoteItem('Accountmenu', '', null)]))))
        ->toContain('>Accountmenu</strong>')
        ->not->toContain('Accountmenu:');
});

it('names the version the site runs in the heading and the version it tells on the card', function (): void {
    $html = updateMailHtml(siteUpdated(updateNote(version: '0.3.0'), version: '0.3.1'));

    expect($html)->toContain('bijgewerkt naar versie 0.3.1.')->toContain('Versie 0.3.0');
});

it('leads to the page of what is new with the button and the address to paste', function (): void {
    $html = updateMailHtml(siteUpdated());

    expect($html)->toContain('href="https://ttvmerwestad.nl/made-cms/whats-new"')
        ->toContain('Lees wat er nieuw is')
        ->toContain('Werkt de knop niet? Plak dit in je browser:')
        ->toContain('>https://ttvmerwestad.nl/made-cms/whats-new</a>');
});

it('says in its foot why it came, and links to help only with a help url', function (): void {
    $html = updateMailHtml(siteUpdated());

    expect($html)->toContain('Je krijgt deze mail omdat je eigenaar bent van TTV Merwestad in Made CMS.')
        ->toContain('MADE</a>: de mensen die je site bouwden, zijn de mensen die je spreekt.')
        ->not->toContain('Hulp nodig?');

    config(['made-cms-package.mail.help_url' => 'https://made-foryou.nl/hulp']);

    expect(updateMailHtml(siteUpdated()))->toContain('href="https://made-foryou.nl/hulp"')->toContain('Hulp nodig?');
});

it('escapes the notes, which a host may change', function (): void {
    $html = updateMailHtml(siteUpdated(updateNote(new: [new ReleaseNoteItem('<b>Vet</b>', 'Een <script>', null)])));

    expect($html)->toContain('&lt;b&gt;Vet&lt;/b&gt;')->not->toContain('<script>');
});

it('sends a plain text version along with the same content', function (): void {
    $text = updateMailText(siteUpdated());

    expect($text)->toContain('Hoi Menno,')
        ->toContain('Made CMS op TTV Merwestad is bijgewerkt naar versie 0.3.0.')
        ->toContain("Je ziet zelf wat er nieuw is\nVanaf nu vertelt het CMS je na elke update wat er veranderd is.")
        ->toContain("Nieuw\n- Wat is er nieuw: Na elke update zie je één keer wat er veranderd is.\n- Accountmenu: Rechtsboven op elk scherm.")
        ->toContain('En 2 verbeteringen.')
        ->toContain("Lees wat er nieuw is:\nhttps://ttvmerwestad.nl/made-cms/whats-new")
        ->toContain('Je krijgt deze mail omdat je eigenaar bent van TTV Merwestad in Made CMS.')
        ->toContain('Gebouwd door MADE: de mensen die je site bouwden, zijn de mensen die je spreekt.')
        ->not->toContain('<')
        ->not->toContain('Het menu bleef staan.');
});

it('writes the mail in English for a CMS in English', function (): void {
    app()->setLocale('en');

    expect(siteUpdated()->toMail(new AnonymousNotifiable)->subject)->toBe('Made CMS on TTV Merwestad was updated to 0.3.0')
        ->and(updateMailHtml(siteUpdated()))->toContain('Read what is new')->toContain('And 2 improvements.');
});
