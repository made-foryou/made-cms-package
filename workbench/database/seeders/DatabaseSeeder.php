<?php

namespace Workbench\Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use Made\CmsPackage\Access\Actions\CreateEditor;
use Made\CmsPackage\Access\Data\NewEditor;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Content\Actions\CreateMediaFolder;
use Made\CmsPackage\Content\Actions\CreateRedirect;
use Made\CmsPackage\Content\Actions\PutPageInMenu;
use Made\CmsPackage\Content\Actions\RebuildLinks;
use Made\CmsPackage\Content\Actions\RebuildMediaUsage;
use Made\CmsPackage\Content\Actions\RecordLinkCheck;
use Made\CmsPackage\Content\Actions\ReplaceMedia;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Actions\SetPageShareImage;
use Made\CmsPackage\Content\Actions\SyncPageTags;
use Made\CmsPackage\Content\Actions\UpdateAltText;
use Made\CmsPackage\Content\Actions\UpdatePage;
use Made\CmsPackage\Content\Actions\UploadMedia;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\NewRedirect;
use Made\CmsPackage\Content\Data\PageChanges;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageTagChoice;
use Made\CmsPackage\Content\Data\UploadedMedia;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Forms\Actions\CloseForm;
use Made\CmsPackage\Forms\Actions\CreateForm;
use Made\CmsPackage\Forms\Actions\OpenForm;
use Made\CmsPackage\Forms\Actions\SetUpForm;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Data\FormDefinition;
use Made\CmsPackage\Forms\Data\FormSetup;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\MailFailure;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Forms\Models\FormSubmission;
use Made\CmsPackage\Forms\Models\FormTally;
use Made\CmsPackage\Support\HttpAnswer;
use Workbench\Database\Factories\UserFactory;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** The editor of the workbench, who uploads and replaces its files. */
    private ?int $editor = null;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // UserFactory::new()->times(10)->create();

        UserFactory::new()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Logs in with a code (see storage/logs) or with the password "password".
        $this->editor = CreateEditor::run(new NewEditor(email: 'editor@example.com', name: 'Menno Tempelaar', password: 'password', roles: [Role::Admin]))->id;

        // Served by Route::madeCms() in workbench/routes/web.php: "/", "/over-ons", "/over-ons/team", "/fotos", "/downloads", "/lid-worden" and "/nieuws" with its articles open. "/concept" is
        // a draft and answers 404, except to a logged-in editor in the edit mode of the CMS: "/concept?made-cms=edit".
        // The positions give the order of the menu and of the pages screen.
        // The first photo clears the files of the library of an earlier build, so it goes before every other one.
        $photo = $this->samplePhoto();

        // Alt-teksten has work: a youth team photo without one on two pages (a proposal from its name), a photo of a
        // camera on the team page (no proposal), and in the folders a photo with only its file name and one on no page.
        $youth = $this->drawnPhoto('Teamfoto jeugd.jpg', [[28, 61, 90], [190, 138, 28], [28, 61, 90]], null, null);
        $camera = $this->drawnPhoto('IMG_4821.jpg', [[243, 241, 232], [190, 138, 28]], null, null);

        // Its columns show the fields of a choice (MADE-240): Kolommen shows the second and third column, the kind of a
        // button its page or its document.
        $about = Page::factory()->published()->atPosition(1)->at('/over-ons')->withStrips([
            $this->strip('hero', ['kop' => 'Over ons', 'intro' => '<p>Onze jeugd traint op woensdag en speelt op zaterdag de competitie.</p>', 'foto' => $youth->id]),
            $this->strip('kolommen', [
                'kop' => ['text' => 'Wat we doen', 'tag' => 'h2'],
                'aantal' => '2',
                'kolom_1' => '<p>We trainen twee avonden per week, voor jeugd en senioren.</p>',
                'kolom_2' => '<p>Op zaterdag spelen onze teams de competitie, thuis en uit.</p>',
                // An address with the anchor of a strip becomes that strip (MADE-200): the button follows Contributie.
                'knoppen' => [
                    ['tekst' => 'Lid worden', 'soort' => 'pagina', 'link' => ['url' => '/lid-worden']],
                    ['tekst' => 'Wat kost het?', 'soort' => 'pagina', 'link' => ['url' => '/lid-worden#contributie']],
                ],
            ]),
        ])->create(['title' => 'Over ons', 'slug' => 'over-ons']);

        Page::factory()->published()->under($about)->at('/over-ons/team')->withStrips([
            $this->strip('hero', ['kop' => 'Ons team', 'intro' => '<p>Parkeren kan gratis op het terrein naast de hal.</p>', 'foto' => $camera->id]),
        ])->create(['title' => 'Team', 'slug' => 'team']);

        // The home page shows every kind of value: rich text, buttons to a page and an address, a photo from the media
        // library (served from the public disk after `php artisan storage:link`), cards and a hidden strip.
        $schedule = $this->teamsFolder();

        Page::factory()->published()->atPosition(0)->at('/')->withStrips([
            $this->strip('hero', [
                'label' => 'Made CMS',
                'kop' => 'Welkom bij de workbench',
                'intro' => '<p>Een pagina uit <strong>stroken</strong>, gerenderd met de Blade-component.</p>',
                'knoppen' => [
                    ['knop' => ['text' => 'Over ons', 'link' => ['page' => $about->id]]],
                    ['knop' => ['text' => 'Mail ons', 'link' => ['url' => 'mailto:info@example.com']]],
                    ['knop' => ['text' => 'Ons verhaal', 'link' => ['url' => '/over-ons.html']]],
                ],
                'foto' => $photo->id,
            ]),
            $this->strip('cards', [
                'kop' => 'Wat je kunt doen',
                'kolommen' => '2',
                'kaarten' => [
                    ['titel' => 'Lees over ons', 'tekst' => "Wie we zijn\nen wat we doen.", 'link' => ['page' => $about->id]],
                    ['titel' => 'Bekijk de broncode', 'tekst' => null, 'link' => ['url' => 'https://github.com/made-foryou/made-cms-package']],
                    ['titel' => 'Zonder link', 'tekst' => 'Een kaart hoeft nergens heen.', 'link' => null],
                ],
            ]),
            // The three newest articles of the news (MADE-249), from the site when the strip is rendered.
            $this->strip('laatste-nieuws', ['kop' => ['text' => 'Laatste nieuws', 'tag' => 'h2'], 'aantal' => '3']),
            $this->strip('hero', ['kop' => 'Verborgen strook: bezoekers zien deze niet'], visible: false),
        ])->create(['title' => 'Home', 'slug' => 'home']);

        Page::factory()->atPosition(2)->at('/concept')->withDraft([
            $this->strip('hero', ['kop' => 'Een pagina die nog niet gepubliceerd is']),
        ])->create(['title' => 'Concept', 'slug' => 'concept']);

        // A gallery with one photo: "Kiezen uit media" in Foto 1 picks several photos at once, the rest as new items.
        [$evening, $tournament, $training] = $this->clubFolder();

        // A shared link to "Over ons" shows the photo of the club evening (the card "Hoe je link gedeeld wordt").
        SetPageShareImage::run($about, $evening->id);

        // The site still links to the source code here, the draft no longer does, which Links says of the place
        // (MADE-212).
        $photos = [
            $this->strip('hero', ['kop' => 'Foto’s']),
            $this->strip('gallery', ['fotos' => [
                ['foto' => $evening->id, 'bijschrift' => 'Clubavond in de kantine'],
                ['foto' => $youth->id, 'bijschrift' => 'De jeugd'],
                ['foto' => $training->id, 'bijschrift' => 'Jeugdtraining'],
            ]]),
        ];

        Page::factory()->published()->atPosition(3)->at('/fotos')->withStrips([
            ...$photos,
            $this->strip('tekst', ['kop' => 'Zelf foto’s plaatsen', 'tekst' => '<p>Hoe dat werkt lees je bij <a href="https://github.com/made-foryou/made-cms-package">de broncode</a>.</p>']),
        ])->withDraft($photos)->create(['title' => 'Foto’s', 'slug' => 'fotos']);

        // Downloads: a document from the library, with the link text of the strip or else the description of the file.
        // It lived at "/bestanden" first: renaming it left a redirect there (issue #94), which its address names.
        $downloads = Page::factory()->published()->atPosition(4)->at('/bestanden')->withStrips([
            $this->strip('hero', ['kop' => 'Downloads']),
            $this->strip('downloads', ['kop' => 'Voor de competitie', 'bestanden' => [['bestand' => $schedule->id, 'titel' => null]]]),
            // A link whose text says nothing, and which chooses for itself how it opens: Links says both (MADE-212).
            $this->strip('tekst', ['kop' => 'Reglementen', 'tekst' => '<p>De reglementen van de bond staan <a href="https://www.nttb.nl" data-cms-new-tab="false" data-cms-rel="nofollow">hier</a>.</p>']),
        ])->create(['title' => 'Downloads', 'slug' => 'bestanden']);

        // A hidden page: its address serves it, with noindex, but the menu and the sitemap leave it out.
        $privacy = Page::factory()->published()->hidden()->atPosition(5)->at('/privacy')->withStrips([
            $this->strip('hero', ['kop' => 'Privacy']),
        ])->create(['title' => 'Privacy', 'slug' => 'privacy']);

        // Competitie links to an address of the site that is gone and to a former site whose domain no longer exists
        // (issue #81): it asks for attention, "Eén link is gebroken" (see checkedLinks()).
        Page::factory()->published()->atPosition(6)->at('/competitie')->withStrips([
            $this->strip('hero', ['kop' => 'Competitie']),
            $this->strip('cards', [
                'kop' => 'Uitslagen en standen',
                'kolommen' => '2',
                'kaarten' => [
                    ['titel' => 'Uitslagen 2024', 'tekst' => 'Het seizoen van vorig jaar.', 'link' => ['url' => '/competitie-2024']],
                    ['titel' => 'Het oude forum', 'tekst' => null, 'link' => ['url' => 'https://uitslagen.invalid/2024']],
                    ['titel' => 'Standen bij de NTTB', 'tekst' => null, 'link' => ['url' => 'https://www.nttb.nl']],
                ],
            ]),
        ])->create(['title' => 'Competitie', 'slug' => 'competitie', 'meta_description' => 'De uitslagen en standen van onze teams.']);

        // Lid worden shows numbers and amounts (MADE-179): the price of the youth is a text a former text field stored,
        // which the panel shows as an amount. Its training times are a table in rich text (MADE-241).
        $join = Page::factory()->published()->atPosition(7)->at('/lid-worden')->withStrips([
            $this->strip('hero', ['kop' => 'Lid worden']),
            $this->strip('contributie', [
                'kop' => 'Contributie 2027',
                'leden' => 142,
                'inschrijfgeld' => ['cents' => 1500, 'currency' => 'EUR'],
                'tarieven' => [
                    ['groep' => 'Senioren', 'bedrag' => ['cents' => 18750, 'currency' => 'EUR']],
                    ['groep' => 'Jeugd', 'bedrag' => '95,50'],
                ],
            ]),
            $this->strip('tekst', [
                'kop' => ['text' => 'Trainingstijden', 'tag' => 'h2', 'style' => 'h3'],
                'tekst' => '<p>Je bent welkom op elke training, ook om eerst <em>gratis</em> mee te doen.</p>'
                    .'<table><thead><tr><th>Groep</th><th>Dag</th><th>Tijd</th></tr></thead><tbody>'
                    .'<tr><td>Jeugd</td><td>Dinsdag</td><td>18:30 – 20:00</td></tr>'
                    .'<tr><td>Senioren</td><td>Donderdag</td><td>20:00 – 22:30</td></tr>'
                    .'</tbody></table>'
                    .'<h3>Je eerste training</h3>'
                    .'<ol><li>Kom een kwartier eerder.</li><li>Neem sportschoenen mee.</li><li>Een batje lenen kan.</li></ol>'
                    // Links in text are destinations too (MADE-203): a page, an address on another site and an email.
                    .'<p>Lees eerst <a data-cms-page="'.$about->id.'">wie we zijn</a>, bekijk <a href="https://www.nttb.nl">de spelregels</a> of <a href="mailto:info@example.org?subject=Proeftraining">mail ons</a>.</p>',
            ]),
        ])->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);

        // News (MADE-243): Nieuws lists the articles of the collection "nieuws" (app/Cms/Collections/News.php), each at
        // its address under it. "De *open* dag" has emphasis in its title; "/nieuws/zomertoernooi" is a draft. Nieuw
        // bericht (MADE-246) makes one in the CMS; the factory writes these. Their fields (MADE-244): "De *open* dag"
        // shows its author, date, photo and summary; "Merwestad 1 kampioen" hides its author and has no summary or
        // photo, so the site shows the opening of its text; the draft has no date until it is published. The news
        // screen (MADE-245) shows every state: "Merwestad 1 kampioen" is live with changes in its draft,
        // "Najaarscompetitie" is planned. On the site (MADE-249) Nieuws lists the four live articles three to a page,
        // with "Najaarscompetitie" and its photo above them as "Binnenkort"; the draft never shows. "Merwestad 1
        // kampioen" is featured (MADE-250), so it stands above the newer "De *open* dag" on Nieuws, while the strip
        // "Laatste nieuws" on the home keeps the newest first. Categories (MADE-251): Clubnieuws, Jeugd and Competitie
        // have articles, Sponsors has none, so the site leaves it out of its filter, and "Nieuwe tafels in de zaal" has
        // no category.
        $club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
        $youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
        $competition = Category::factory()->named('Competitie')->atPosition(2)->create();
        Category::factory()->named('Sponsors')->atPosition(3)->create();
        $news = Page::factory()->published()->atPosition(8)->at('/nieuws')->withStrips([
            $this->strip('hero', ['kop' => 'Nieuws', 'intro' => '<p>Wat er speelt bij de club.</p>']),
        ])->create(['title' => 'Nieuws', 'slug' => 'nieuws', 'type' => 'nieuwsoverzicht']);
        Page::factory()->article($news)->published()->at('/nieuws/open-dag')->byAuthor($this->editor)
            ->datedAt(now()->subDays(3)->setTime(10, 0))->withPhoto($evening)->withStrips([
                $this->strip('tekst', [
                    'kop' => ['text' => 'Kom een balletje slaan', 'tag' => 'h2', 'style' => 'h2'],
                    'tekst' => '<p>Op zaterdag 14 maart staat de zaal open voor iedereen. Neem sportschoenen mee; een batje lenen kan.</p>'
                        .'<p>Onze trainers laten zien hoe je een bal met effect slaat, en wie wil speelt een partijtje tegen een van de teams. '
                        .'Kinderen vanaf acht jaar zijn welkom, net als hun ouders. De koffie staat klaar vanaf tien uur.</p>',
                ]),
            ])->create(['title' => 'De *open* dag', 'slug' => 'open-dag', 'summary' => 'Op zaterdag 14 maart staat de zaal open voor iedereen die een balletje wil slaan.', 'category_id' => $club->id]);
        Page::factory()->article($news)->published()->featured()->at('/nieuws/kampioen')->byAuthor($this->editor, shown: false)
            ->datedAt(now()->subWeeks(2)->setTime(21, 30))->withStrips([
                $this->strip('tekst', [
                    'kop' => ['text' => 'Na een spannende laatste avond', 'tag' => 'h2', 'style' => 'h2'],
                    'tekst' => '<p>Merwestad 1 werd kampioen in de derde divisie en speelt volgend seizoen een klasse hoger.</p>',
                ]),
            ])->withDraft([
                $this->strip('tekst', [
                    'kop' => ['text' => 'Na een spannende laatste avond', 'tag' => 'h2', 'style' => 'h2'],
                    'tekst' => '<p>Merwestad 1 werd kampioen in de derde divisie en speelt volgend seizoen een klasse hoger. Het feest is op vrijdag.</p>',
                ]),
            ])->create(['title' => 'Merwestad 1 kampioen', 'slug' => 'kampioen', 'category_id' => $competition->id]);
        Page::factory()->article($news)->published()->at('/nieuws/nieuwe-tafels')->byAuthor($this->editor)
            ->datedAt(now()->subWeeks(5)->setTime(19, 0))->withStrips([
                $this->strip('tekst', [
                    'kop' => ['text' => 'Zes nieuwe tafels', 'tag' => 'h2', 'style' => 'h2'],
                    'tekst' => '<p>Dankzij de sponsors staan er zes nieuwe tafels in de zaal. De oude gaan naar de jeugd.</p>',
                ]),
            ])->create(['title' => 'Nieuwe tafels in de zaal', 'slug' => 'nieuwe-tafels', 'summary' => 'Dankzij de sponsors staan er zes nieuwe tafels in de zaal.']);
        Page::factory()->article($news)->published()->at('/nieuws/jeugdkamp')->byAuthor($this->editor)
            ->datedAt(now()->subWeeks(8)->setTime(12, 0))->withStrips([
                $this->strip('tekst', [
                    'kop' => ['text' => 'Drie dagen tafeltennis', 'tag' => 'h2', 'style' => 'h2'],
                    'tekst' => '<p>In de herfstvakantie ging de jeugd drie dagen op kamp. Er werd getraind, gezwommen en tot laat gespeeld.</p>',
                ]),
            ])->create(['title' => 'Jeugdkamp in de herfstvakantie', 'slug' => 'jeugdkamp', 'category_id' => $youth->id]);
        Page::factory()->article($news)->at('/nieuws/najaarscompetitie')->byAuthor($this->editor)->withPhoto($photo)
            ->scheduledAt(now()->addDays(4)->setTime(9, 0), $this->editor)->withDraft([
                $this->strip('tekst', [
                    'kop' => ['text' => 'Zes teams doen mee', 'tag' => 'h2', 'style' => 'h2'],
                    'tekst' => '<p>In september begint de najaarscompetitie. Merwestad speelt met zes teams.</p>',
                ]),
            ])->create(['title' => 'Najaarscompetitie', 'slug' => 'najaarscompetitie', 'updated_by' => $this->editor, 'category_id' => $competition->id]);
        Page::factory()->article($news)->at('/nieuws/zomertoernooi')->byAuthor($this->editor)->withPhoto($tournament)->withDraft([
            $this->strip('tekst', [
                'kop' => ['text' => 'Schrijf je in', 'tag' => 'h2', 'style' => 'h2'],
                'tekst' => '<p>Het zomertoernooi is in juli, voor leden en hun vrienden.</p>',
            ]),
        ])->create(['title' => 'Zomertoernooi', 'slug' => 'zomertoernooi', 'summary' => 'In juli spelen leden en hun vrienden het zomertoernooi.', 'category_id' => $club->id]);

        // The factories write the strips without the Actions, so the library learns from them where its photo is.
        RebuildMediaUsage::run();
        RebuildLinks::run();

        // Redirects (issue #91): "/over" sends on to Over ons for good and "/nttb" to the NTTB until next month.
        // "/zomeractie" ended three months ago and answers 404; "/inschrijven" is a chain through "/lid-oud". The
        // Actions refuse the last two, so the factory writes them.
        CreateRedirect::run(new NewRedirect(PagePath::fromString('/over'), LinkTarget::page($about->id)));
        CreateRedirect::run(new NewRedirect(PagePath::fromString('/nttb'), LinkTarget::from(['url' => 'https://www.nttb.nl']) ?? throw new LogicException('No address.'), RedirectType::Temporary, now()->addMonth()->toImmutable()));
        Redirect::factory()->at('/zomeractie')->toUrl('https://www.nttb.nl')->temporary(now()->subMonths(3)->toDateString())->create();
        Redirect::factory()->at('/lid-oud')->toPage($about)->create();
        Redirect::factory()->at('/inschrijven')->toUrl('/lid-oud')->create();

        UpdatePage::run($downloads, new PageChanges(title: 'Downloads', slug: 'downloads', parentId: null, inMenu: true, editorId: $this->editor));

        // The footer menu and the top bar (MADE-259), each in an order of its own. Privacy is hidden: it keeps its place in
        // the footer menu, but the site leaves it out until it shows again.
        PutPageInMenu::run($join, 'footer');
        PutPageInMenu::run($downloads, 'footer');
        PutPageInMenu::run($privacy, 'footer');
        PutPageInMenu::run($join, 'topbar');

        // Tags (MADE-260): the pages of the spring campaign, and what still needs a look before the season starts.
        SyncPageTags::run($join, new PageTagChoice([], 'Actie'));
        SyncPageTags::run($about, new PageTagChoice([], 'Nakijken'));
        SyncPageTags::run($downloads, new PageTagChoice([], 'Nakijken'));
        SyncPageTags::run($privacy, new PageTagChoice(PageTag::query()->ofPage($downloads)->tagIds(), 'Actie'));

        $this->deadDoors();
        $this->forms();
        $this->checkedLinks();
    }

    /**
     * The screen Redirects has work (issue #93): addresses where visitors found a dead door, each with a proposal. A page
     * of the former site that "Ons verhaal" on Home still links to (the same name as Over ons), a file below the address
     * Downloads left (its history), and one only a few people try; two only bots tried, folded away below the list; an
     * address ignored ten days ago, and the use of "/over".
     */
    private function deadDoors(): void
    {
        $door = static function (string $path, array $hits, int $firstSeen = 20): void {
            NotFoundPath::factory()->at($path)->seen(now()->subDays($firstSeen)->toImmutable(), now()->subDay()->toImmutable())->create();

            foreach ($hits as [$source, $count, $daysAgo, $referrer]) {
                AddressHit::factory()->at($path)->outcome(HitOutcome::NotFound)->daysAgo($daysAgo)->from($source, $referrer)->hits($count)->create();
            }
        };

        $door('/over-ons.html', [[VisitSource::Google, 9, 2, ''], [VisitSource::Internal, 3, 1, '/'], [VisitSource::Direct, 2, 4, '']]);
        $door('/bestanden/schema-najaar.pdf', [[VisitSource::Google, 2, 3, ''], [VisitSource::External, 1, 6, '']]);
        $door('/fotos-2024', [[VisitSource::Direct, 4, 5, '']]);
        // Only bots tried these, so Redirects folds them away below the list (MADE-273).
        $door('/oude-feed', [[VisitSource::Bot, 31, 1, '']]);
        $door('/random-xyz.php', [[VisitSource::Bot, 4, 2, '']]);

        NotFoundPath::factory()->at('/oude-agenda')->seen(now()->subDays(40)->toImmutable(), now()->subDays(2)->toImmutable())->ignoredAt(now()->subDays(10)->toImmutable())->create();
        AddressHit::factory()->at('/oude-agenda')->outcome(HitOutcome::NotFound)->daysAgo(2)->from(VisitSource::Direct, '')->hits(7)->create();
        AddressHit::factory()->at('/over')->outcome(HitOutcome::Redirected)->daysAgo(3)->from(VisitSource::Google, '')->hits(12)->create();

        // Googlebot fetched Over ons three days ago: its card of Google says so under "Staat in de sitemap" (issue #96).
        AddressHit::factory()->at('/over-ons')->outcome(HitOutcome::Page)->daysAgo(3)->from(VisitSource::Googlebot, '')->hits(1)->create();
    }

    /**
     * What the check of the links found last night at 03:10 (issue #81), noted as it would be so the workbench needs no
     * network: the address of the site that is gone (broken at once), the former site whose domain no longer exists
     * (broken after the second night), the NTTB that refuses the check, and the source code that works. The redirect
     * "/uitslagen-2024" sends its visitors to the former site, so Redirects shows it under "werken niet".
     * `php artisan made-cms:links:check` asks them for real.
     */
    private function checkedLinks(): void
    {
        CreateRedirect::run(new NewRedirect(PagePath::fromString('/uitslagen-2024'), LinkTarget::from(['url' => 'https://uitslagen.invalid/2024']) ?? throw new LogicException('No address.')));

        $at = now()->setTime(3, 10)->toImmutable();
        $found = static function (string $url, HttpAnswer ...$answers) use ($at): void {
            $link = ResolveLink::run(LinkTarget::from(['url' => $url]) ?? throw new LogicException('No address.')) ?? throw new LogicException('No destination.');

            foreach ($answers as $answer) {
                RecordLinkCheck::run($link, $answer, $at);
            }
        };

        $found('/competitie-2024', new HttpAnswer(status: 404, milliseconds: 38));
        $found('https://uitslagen.invalid/2024', new HttpAnswer(failure: HttpAnswer::DNS), new HttpAnswer(failure: HttpAnswer::DNS));
        $found('https://www.nttb.nl', new HttpAnswer(status: 403, milliseconds: 212));
        $found('https://github.com/made-foryou/made-cms-package', new HttpAnswer(status: 200, milliseconds: 412));
    }

    /**
     * A strip in the form it is stored in cms_pages.
     *
     * @param  array<string, mixed>  $values
     * @return array{id: string, type: string, visible: bool, values: array<string, mixed>}
     */
    private function strip(string $type, array $values, bool $visible = true): array
    {
        return ['id' => (string) Str::uuid(), 'type' => $type, 'visible' => $visible, 'values' => $values];
    }

    /**
     * A photo in the media library, drawn here so the workbench needs no image of its own: bands of the colours of
     * the CMS, uploaded as an editor would, so it is scaled down to WebP with its original next to it.
     */
    private function samplePhoto(): Media
    {
        // The build wipes the database, so the files of the library from an earlier build belong to no row any more.
        Storage::disk(config()->string('made-cms-package.media.disk'))->deleteDirectory('media');

        return $this->drawnPhoto('Voorbeeldfoto workbench.jpg', [[14, 43, 38], [28, 61, 90], [190, 138, 28], [243, 241, 232]], null, 'Vier vlakken in de kleuren van Made CMS');
    }

    /**
     * A folder Teams for the picker: two photos, one without an alt text (its amber dot) and one replaced once, so its
     * former version waits to be put back, and a document the picker of an image never shows, which the downloads link
     * to.
     */
    private function teamsFolder(): Media
    {
        $teams = CreateMediaFolder::run('Teams');

        $teamPhoto = $this->drawnPhoto('Teamfoto Merwestad 1.jpg', [[28, 61, 90], [243, 241, 232]], $teams, 'Het eerste team voor de tafels');
        $path = $this->drawnFile([[243, 241, 232], [28, 61, 90], [243, 241, 232]]);

        try {
            ReplaceMedia::run($teamPhoto, new UploadedMedia($path, 'Teamfoto Merwestad 2026.jpg', null, $this->editor));
        } finally {
            unlink($path);
        }
        $this->drawnPhoto('Training dinsdag.jpg', [[190, 138, 28], [14, 43, 38], [190, 138, 28]], $teams, null);

        $path = sys_get_temp_dir().'/made-cms-document-'.Str::random(16).'.pdf';
        file_put_contents($path, "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");

        try {
            $schedule = UploadMedia::run(new UploadedMedia($path, 'Wedstrijdschema najaar.pdf', $teams->id, $this->editor));
        } finally {
            unlink($path);
        }

        return UpdateAltText::run($schedule, 'Wedstrijdschema najaar (pdf)');
    }

    /**
     * The screen Formulieren in every state: an open form with a waiting mail, one whose first attempt never came, a
     * quiet one, a closed one, a draft of the editor and a draft from the code of the site.
     */
    private function forms(): void
    {
        $email = new FieldDefinition(label: 'E-mailadres', kind: FieldKind::Email, required: true);
        $contact = $this->form('Contact', [new FieldDefinition(label: 'Naam', kind: FieldKind::ShortText), $email, new FieldDefinition(label: 'Bericht', kind: FieldKind::LongText)]);
        $trial = $this->form('Proefles aanvragen', [$email], 'training@example.org');
        $terms = Page::query()->published()->orderBy('id')->firstOrFail();
        // Every kind of field, to look at the form on the site: /werkbank/formulier?formulier=zaal-huren.
        $hall = $this->form('Zaal huren', [
            new FieldDefinition(label: 'Naam', kind: FieldKind::ShortText, required: true, settings: ['content' => 'name']),
            new FieldDefinition(label: 'E-mailadres', kind: FieldKind::Email, help: 'Hier sturen we ons antwoord heen.', required: true, settings: ['confirm' => true]),
            new FieldDefinition(label: 'Telefoonnummer', kind: FieldKind::Phone, settings: ['dutch_only' => true]),
            new FieldDefinition(label: 'Datum', kind: FieldKind::Date, required: true, settings: ['earliest' => 'tomorrow', 'latest' => 'year']),
            new FieldDefinition(label: 'Aantal gasten', kind: FieldKind::Number, required: true, settings: ['min' => 10, 'max' => 120, 'unit' => 'personen']),
            new FieldDefinition(label: 'Wat voor bijeenkomst is het?', kind: FieldKind::Choice, required: true, settings: ['options' => ['Vergadering', 'Verjaardag', 'Toernooi'], 'other' => true]),
            new FieldDefinition(label: 'Wat heb je nodig?', kind: FieldKind::Choices, help: 'Kies er hoogstens twee.', settings: ['options' => ['Koffie en thee', 'Beamer', 'Tafels'], 'max_choices' => 2]),
            new FieldDefinition(label: 'Dagdeel', kind: FieldKind::Select, required: true, settings: ['options' => ['Ochtend', 'Middag', 'Avond'], 'placeholder' => 'Kies een dagdeel']),
            new FieldDefinition(label: 'Bijzonderheden', kind: FieldKind::LongText, settings: ['max_length' => 500, 'counter' => true]),
            new FieldDefinition(label: 'Ik ga akkoord met de huisregels', kind: FieldKind::Checkbox, required: true, settings: ['link' => ResolveLink::run(LinkTarget::page($terms->id))?->id]),
        ], 'zaalverhuur@example.org');
        $camp = $this->form('Zomerkamp', [$email], 'kamp@example.org');
        $this->form('Vrijwilligers', [$email], open: false);
        SetUpForm::run(new FormSetup('lid-worden', new FormDefinition(name: 'Lid worden', fields: [$email]), open: false));

        FormTally::factory()->for($contact)->create(['day' => now()->subMonth()->toDateString(), 'count' => 23, 'last_at' => now()->subMonth()]);
        FormTally::factory()->for($contact)->create(['count' => 4, 'last_at' => now()->subHour()]);
        FormTally::factory()->for($trial)->create(['day' => now()->subDay()->toDateString(), 'count' => 1, 'last_at' => now()->subDay()]);
        FormTally::factory()->for($hall)->create(['count' => 1, 'last_at' => now()->subHours(2)]);
        FormTally::factory()->for($camp)->create(['day' => now()->subMonths(4)->toDateString(), 'count' => 61, 'last_at' => now()->subMonths(4)]);
        FormSubmission::factory()->for($contact)->failed(MailFailure::NoConnection, attempts: 3)->count(2)->create();
        FormSubmission::factory()->for($hall)->create(['next_attempt_at' => now()->subHour()]);
        CloseForm::run($camp);
    }

    /**
     * @param  list<FieldDefinition>  $fields
     */
    private function form(string $name, array $fields, string $mailTo = 'info@example.org', bool $open = true): Form
    {
        $form = CreateForm::run(new FormDefinition(name: $name, fields: $fields, mailTo: $mailTo), $this->editor);

        return $open ? OpenForm::run($form) : $form;
    }

    /**
     * A folder Clubleven for the gallery: three photos to pick at once, the last with only its file name as alt text.
     *
     * @return list<Media>
     */
    private function clubFolder(): array
    {
        $club = CreateMediaFolder::run('Clubleven');

        return [
            $this->drawnPhoto('Clubavond.jpg', [[14, 43, 38], [190, 138, 28]], $club, 'Leden aan de tafels tijdens de clubavond'),
            $this->drawnPhoto('Toernooi zomer.jpg', [[243, 241, 232], [14, 43, 38], [243, 241, 232], [14, 43, 38]], $club, 'Het zomertoernooi in de sporthal'),
            $this->drawnPhoto('Jeugdtraining.jpg', [[190, 138, 28], [243, 241, 232]], $club, 'Jeugdtraining.jpg'),
        ];
    }

    /**
     * A photo uploaded as an editor would, so it is scaled down to WebP with its original next to it: upright bands of
     * colour, drawn here so the workbench needs no image of its own.
     *
     * @param  list<array{int, int, int}>  $bands
     */
    private function drawnPhoto(string $name, array $bands, ?MediaFolder $folder, ?string $alt): Media
    {
        $path = $this->drawnFile($bands);

        try {
            $media = UploadMedia::run(new UploadedMedia($path, $name, $folder?->id, $this->editor));
        } finally {
            unlink($path);
        }

        return $alt === null ? $media : UpdateAltText::run($media, $alt);
    }

    /**
     * A jpg of upright bands of colour in the temporary folder; the caller removes it.
     *
     * @param  list<array{int, int, int}>  $bands
     */
    private function drawnFile(array $bands): string
    {
        $image = imagecreatetruecolor(2400, 1350);
        $width = intdiv(2400, count($bands));

        foreach ($bands as $band => [$red, $green, $blue]) {
            imagefilledrectangle($image, $band * $width, 0, ($band + 1) * $width - 1, 1349, (int) imagecolorallocate($image, $red, $green, $blue));
        }

        $path = sys_get_temp_dir().'/made-cms-photo-'.Str::random(16).'.jpg';
        imagejpeg($image, $path, 85);

        return $path;
    }
}
