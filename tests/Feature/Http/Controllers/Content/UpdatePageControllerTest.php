<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost', 'app.name' => 'TTV Merwestad']);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

it('saves the basics and says so', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    $this->from('/made-cms/pages/'.$page->id)
        ->put('made-cms/pages/'.$page->id, ['title' => 'Wie we zijn', 'slug' => 'wie-we-zijn', 'parent_id' => '', 'in_menu' => '0'])
        ->assertRedirect('/made-cms/pages/'.$page->id);

    expect($page->refresh()->title)->toBe('Wie we zijn')
        ->and($page->route?->path)->toBe('/wie-we-zijn')
        ->and($page->in_menu)->toBeFalse();

    $this->get('made-cms/pages/'.$page->id)->assertSee('Wie we zijn is opgeslagen.');
});

it('comes back at the basics, which say that the address it left sends its visitors on', function (): void {
    useStripTypes();
    $teams = Page::factory()->published()->at('/teams-overzicht')->create(['title' => 'Teams', 'slug' => 'teams-overzicht']);
    Page::factory()->published()->under($teams)->at('/teams-overzicht/merwestad-1')->create(['slug' => 'merwestad-1']);
    $link = Link::factory()->toPage($teams)->create();
    $home = Page::factory()->published()->at('/')->withStrips([storedStrip('hero', ['actie' => ['text' => 'Teams', 'link' => ['link' => $link->id]]], id: 'a')])->create(['slug' => 'home']);
    SyncLinkUsage::run($home);

    $this->put('made-cms/pages/'.$teams->id, ['title' => 'Teams', 'slug' => 'teams', 'parent_id' => '', 'in_menu' => '1'])
        ->assertRedirect('/made-cms/pages/'.$teams->id.'#made-cms-basis');

    $this->get('made-cms/pages/'.$teams->id)
        ->assertSee('/teams-overzicht stuurt nu door naar /teams, permanent.')
        ->assertSee('De pagina eronder stuurt ook door.')
        ->assertSee('De link op je site wijst al naar het nieuwe adres; links van buitenaf en zoekmachines komen via de redirect goed terecht.')
        ->assertDontSee('Bekijk in Redirects')
        ->assertDontSee('Teams is opgeslagen.');

    $this->get('made-cms/pages/'.$teams->id)->assertDontSee('stuurt nu door naar /teams, permanent.');
});

it('links the notice of an address that moved to Redirects for an editor who opens it', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $page = Page::factory()->published()->at('/teams-overzicht')->create(['title' => 'Teams', 'slug' => 'teams-overzicht']);

    $this->put('made-cms/pages/'.$page->id, ['title' => 'Teams', 'slug' => 'teams', 'parent_id' => '', 'in_menu' => '1']);

    $this->get('made-cms/pages/'.$page->id)
        ->assertSee('Links van buitenaf en zoekmachines komen via de redirect goed terecht.')
        ->assertSee('href="/made-cms/redirects"', false)
        ->assertSee('Bekijk in Redirects');
});

it('only says that a page that was never published is saved when its address changes', function (): void {
    $page = Page::factory()->at('/teams-overzicht')->create(['title' => 'Teams', 'slug' => 'teams-overzicht']);

    $this->put('made-cms/pages/'.$page->id, ['title' => 'Teams', 'slug' => 'teams', 'parent_id' => '', 'in_menu' => '1'])
        ->assertRedirect('/made-cms/pages/'.$page->id);

    $this->get('made-cms/pages/'.$page->id)
        ->assertSee('Teams is opgeslagen.')
        ->assertDontSee('stuurt nu door');
});

it('changes the type of the page', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    $this->put('made-cms/pages/'.$page->id, ['title' => 'Teams', 'slug' => 'teams', 'parent_id' => '', 'in_menu' => '1', 'type' => 'team']);

    expect($page->refresh()->type)->toBe('team');

    $this->put('made-cms/pages/'.$page->id, ['title' => 'Teams', 'slug' => 'teams', 'parent_id' => '', 'in_menu' => '1', 'type' => '']);

    expect($page->refresh()->type)->toBeNull();
});

it('keeps the type when the form does not choose one', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams', 'type' => 'team']);

    $this->put('made-cms/pages/'.$page->id, ['title' => 'Onze teams', 'slug' => 'teams', 'parent_id' => '', 'in_menu' => '1']);

    expect($page->refresh()->type)->toBe('team');
});

it('refuses a type the site does not define', function (): void {
    usePageTypes();
    $page = Page::factory()->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);

    $this->from('/made-cms/pages/'.$page->id)
        ->put('made-cms/pages/'.$page->id, ['title' => 'Teams', 'slug' => 'teams', 'parent_id' => '', 'in_menu' => '1', 'type' => 'contact'])
        ->assertRedirect('/made-cms/pages/'.$page->id)
        ->assertSessionHasErrors(['type' => 'Die soort pagina kent de site niet (meer). Kies een andere soort.']);

    expect($page->refresh()->type)->toBeNull();
});

it('moves the page under another parent', function (): void {
    $about = Page::factory()->atPosition(0)->at('/over-ons')->create(['slug' => 'over-ons']);
    $team = Page::factory()->atPosition(1)->at('/team')->create(['title' => 'Team', 'slug' => 'team']);

    $this->put('made-cms/pages/'.$team->id, ['title' => 'Team', 'slug' => 'team', 'parent_id' => (string) $about->id, 'in_menu' => '1']);

    expect($team->refresh()->route?->path)->toBe('/over-ons/team');
});

it('refuses a parent under the page itself', function (): void {
    $about = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $team = Page::factory()->under($about)->at('/over-ons/team')->create();

    $this->from('/made-cms/pages/'.$about->id)
        ->put('made-cms/pages/'.$about->id, ['title' => 'Over ons', 'slug' => 'over-ons', 'parent_id' => (string) $team->id, 'in_menu' => '1'])
        ->assertRedirect('/made-cms/pages/'.$about->id)
        ->assertSessionHasErrors('parent_id');

    expect($about->refresh()->parent_id)->toBeNull();
});

it('refuses an address another page has', function (): void {
    Page::factory()->at('/contact')->create();
    $page = Page::factory()->at('/over-ons')->create(['slug' => 'over-ons']);

    $this->from('/made-cms/pages/'.$page->id)
        ->put('made-cms/pages/'.$page->id, ['title' => 'Over ons', 'slug' => 'contact', 'parent_id' => '', 'in_menu' => '1'])
        ->assertSessionHasErrors(['slug' => 'Dat adres heeft al een andere pagina.']);
});

it('refuses an address that gets longer than 120 characters once it is made', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    $this->from('/made-cms/pages/'.$page->id)
        ->put('made-cms/pages/'.$page->id, ['title' => 'Over ons', 'slug' => str_repeat('щ', 50), 'parent_id' => '', 'in_menu' => '1'])
        ->assertSessionHasErrors(['slug' => 'Houd het adres op hooguit 120 tekens. Een letter als ß of щ telt daarin als meer tekens.']);

    expect($page->refresh()->slug)->toBe('over-ons')
        ->and($page->route?->path)->toBe('/over-ons');
});

it('refuses an address that makes the address of a page under it longer than 255 characters', function (): void {
    $page = Page::factory()->at('/'.str_repeat('p', 10))->create(['title' => 'Pagina', 'slug' => str_repeat('p', 10)]);
    $child = Page::factory()->under($page)->at('/'.str_repeat('p', 10).'/'.str_repeat('c', 120))->create(['slug' => str_repeat('c', 120)]);
    Page::factory()->under($child)->at('/'.str_repeat('p', 10).'/'.str_repeat('c', 120).'/'.str_repeat('g', 120))->create(['slug' => str_repeat('g', 120)]);

    $this->from('/made-cms/pages/'.$page->id)
        ->put('made-cms/pages/'.$page->id, ['title' => 'Pagina', 'slug' => str_repeat('p', 13), 'parent_id' => '', 'in_menu' => '1'])
        ->assertSessionHasErrors(['slug' => 'Het hele adres wordt dan langer dan 255 tekens, bij deze pagina of een pagina eronder. Kies een korter adres.']);

    expect($page->refresh()->route?->path)->toBe('/'.str_repeat('p', 10));
});

it('keeps the address of the home page when the form has no address', function (): void {
    $home = Page::factory()->at('/')->create(['title' => 'Home', 'slug' => 'home']);

    $this->put('made-cms/pages/'.$home->id, ['title' => 'Welkom', 'in_menu' => '1'])
        ->assertRedirect('/made-cms/pages/'.$home->id);

    expect($home->refresh()->title)->toBe('Welkom')
        ->and($home->route?->path)->toBe('/');
});

it('hides the page with the switch for visitors and shows it again', function (): void {
    $page = Page::factory()->published()->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);
    $basics = ['title' => 'Privacy', 'slug' => 'privacy', 'parent_id' => '', 'in_menu' => '1'];

    $this->put('made-cms/pages/'.$page->id, [...$basics, 'visible' => '0'])->assertRedirect('/made-cms/pages/'.$page->id);

    expect($page->refresh()->hidden)->toBeTrue();

    $this->put('made-cms/pages/'.$page->id, [...$basics, 'visible' => '1']);

    expect($page->refresh()->hidden)->toBeFalse();
});

it('keeps whether visitors see the page when the form has no switch for it', function (): void {
    $page = Page::factory()->published()->hidden()->at('/privacy')->create(['title' => 'Privacy', 'slug' => 'privacy']);

    $this->put('made-cms/pages/'.$page->id, ['title' => 'Privacyverklaring', 'slug' => 'privacy', 'parent_id' => '', 'in_menu' => '1']);

    expect($page->refresh()->title)->toBe('Privacyverklaring')
        ->and($page->hidden)->toBeTrue();
});

it('notes the editor who saves the basics', function (): void {
    $editor = Editor::factory()->create();
    $this->actingAs($editor, 'made-cms');
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    $this->put('made-cms/pages/'.$page->id, ['title' => 'Wie we zijn', 'slug' => 'over-ons', 'parent_id' => '', 'in_menu' => '1']);

    expect($page->refresh()->updated_by)->toBe($editor->id);
});

describe('Publiceren op een moment', function (): void {
    beforeEach(function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-11-27 14:00:00'));
        $this->page = Page::factory()->withDraft([])->at('/teams')->create(['title' => 'Teams', 'slug' => 'teams']);
        $this->basics = ['title' => 'Teams', 'slug' => 'teams', 'parent_id' => '', 'in_menu' => '1'];
    });

    it('plans the publication with the basics and says it is saved', function (): void {
        $editor = Editor::factory()->create();
        $this->actingAs($editor, 'made-cms');

        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'scheduled' => '1', 'publish_at' => '2026-11-28T09:00'])
            ->assertRedirect('/made-cms/pages/'.$this->page->id);

        expect($this->page->refresh()->publish_at?->toDateTimeString())->toBe('2026-11-28 09:00:00')
            ->and($this->page->scheduled_by)->toBe($editor->id);

        $this->get('made-cms/pages/'.$this->page->id)->assertSee('Teams is opgeslagen.');
    });

    it('takes a moment with seconds as the browser may send it', function (): void {
        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'scheduled' => '1', 'publish_at' => '2026-11-28T09:00:00']);

        expect($this->page->refresh()->publish_at?->toDateTimeString())->toBe('2026-11-28 09:00:00');
    });

    it('reads the moment in the timezone of the app', function (): void {
        config(['app.timezone' => 'Europe/Amsterdam']);

        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'scheduled' => '1', 'publish_at' => '2026-11-28T10:00']);

        expect(DB::table('cms_pages')->where('id', $this->page->id)->value('publish_at'))->toStartWith('2026-11-28 09:00:00');
    });

    it('takes the planned publication away with the switch off', function (): void {
        $this->page->forceFill(['publish_at' => '2026-11-28 09:00:00'])->save();

        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'scheduled' => '0', 'publish_at' => '2026-11-28T09:00']);

        expect($this->page->refresh()->publish_at)->toBeNull();
    });

    it('keeps the planned publication when the form has no switch for it', function (): void {
        $this->page->forceFill(['publish_at' => '2026-11-28 09:00:00'])->save();

        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'title' => 'Onze teams']);

        expect($this->page->refresh()->publish_at?->toDateTimeString())->toBe('2026-11-28 09:00:00');
    });

    it('keeps a planned moment that passed when the basics are saved', function (): void {
        $this->page->forceFill(['publish_at' => '2026-11-27 09:00:00'])->save();

        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'title' => 'Onze teams', 'scheduled' => '1', 'publish_at' => '2026-11-27T09:00'])
            ->assertSessionHasNoErrors();

        expect($this->page->refresh()->title)->toBe('Onze teams')
            ->and($this->page->publish_at?->toDateTimeString())->toBe('2026-11-27 09:00:00');
    });

    it('refuses another moment that passed and saves nothing', function (): void {
        $this->from('/made-cms/pages/'.$this->page->id)
            ->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'title' => 'Onze teams', 'scheduled' => '1', 'publish_at' => '2026-11-27T13:00'])
            ->assertRedirect('/made-cms/pages/'.$this->page->id)
            ->assertSessionHasErrors(['publish_at' => 'Dat moment is al voorbij. Kies een moment in de toekomst.']);

        expect($this->page->refresh()->title)->toBe('Teams')
            ->and($this->page->publish_at)->toBeNull();
    });

    it('asks for the moment when the switch is on', function (string $moment): void {
        $this->from('/made-cms/pages/'.$this->page->id)
            ->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'scheduled' => '1', 'publish_at' => $moment])
            ->assertSessionHasErrors(['publish_at' => 'Kies de datum en de tijd waarop hij live gaat.']);

        expect($this->page->refresh()->publish_at)->toBeNull();
    })->with(['', 'morgen', '28-11-2026 09:00']);

    it('shows the refusal at the field with the switch on', function (): void {
        $this->from('/made-cms/pages/'.$this->page->id)
            ->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'scheduled' => '1', 'publish_at' => '2026-11-27T13:00']);

        expect((string) $this->get('made-cms/pages/'.$this->page->id)->getContent())
            ->toContain('id="made-cms-scheduled" name="scheduled" value="1" checked aria-describedby')
            ->toContain('value="2026-11-27T13:00"')
            ->toContain('<p class="veld-fout" id="made-cms-publish_at-fout">Dat moment is al voorbij. Kies een moment in de toekomst.</p>');
    });
});

describe('the other menus of the site', function (): void {
    beforeEach(function (): void {
        config(['made-cms-package.menus' => ['footer' => 'Footermenu', 'top-bar' => 'Topbalk']]);
        $this->contact = Page::factory()->inOtherMenu('footer', 0)->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
        $this->page = Page::factory()->inOtherMenu('top-bar', 0)->at('/lid-worden')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
        $this->basics = ['title' => 'Lid worden', 'slug' => 'lid-worden', 'parent_id' => '', 'in_menu' => '1'];
    });

    /**
     * @return list<int>
     */
    function pagesInMenu(string $menu): array
    {
        return MenuItem::query()->inMenu($menu)->inMenuOrder()->pluck('page_id')->map(intval(...))->all();
    }

    it('puts the page last in the menus switched on and takes it out of the menus switched off', function (): void {
        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'menus' => ['footer' => '1', 'top-bar' => '0']])
            ->assertRedirect('/made-cms/pages/'.$this->page->id);

        expect(pagesInMenu('footer'))->toBe([$this->contact->id, $this->page->id])
            ->and(pagesInMenu('top-bar'))->toBe([]);
    });

    it('leaves the other menus as they are for a form without their switches', function (): void {
        $this->put('made-cms/pages/'.$this->page->id, $this->basics);

        expect(pagesInMenu('top-bar'))->toBe([$this->page->id])
            ->and(pagesInMenu('footer'))->toBe([$this->contact->id]);
    });

    it('passes over a menu the site does not name', function (): void {
        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'menus' => ['footer' => '1', 'top-bar' => '1', 'zijbalk' => '1']]);

        expect(MenuItem::query()->where('menu', 'zijbalk')->count())->toBe(0)
            ->and(pagesInMenu('footer'))->toBe([$this->contact->id, $this->page->id]);
    });

    it('refuses switches that are no list', function (): void {
        $this->from('/made-cms/pages/'.$this->page->id)
            ->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'menus' => 'footer'])
            ->assertSessionHasErrors(['menus' => 'Kies per menu of de pagina erin staat.']);

        expect(pagesInMenu('top-bar'))->toBe([$this->page->id]);
    });
});

describe('the tags of the page', function (): void {
    beforeEach(function (): void {
        $this->page = Page::factory()->withTags('Archief')->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
        $this->basics = ['title' => 'Contact', 'slug' => 'contact', 'parent_id' => '', 'in_menu' => '1', 'tags_sent' => '1'];
    });

    /**
     * @return list<string>
     */
    function tagsOfPage(Page $page): array
    {
        return PageTag::query()->ofPage($page)->with('tag')->get()->map(fn (PageTag $row): string => (string) $row->tag?->name)->sort()->values()->all();
    }

    it('gives the page the ticked tags and the new one with Opslaan', function (): void {
        $actie = Tag::factory()->named('Actie')->create();

        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'tags' => [$actie->id], 'new_tag' => ' Zomer '])
            ->assertRedirect('/made-cms/pages/'.$this->page->id);

        expect(tagsOfPage($this->page))->toBe(['Actie', 'Zomer']);
    });

    it('takes every tag off the page when the list is sent without a tick', function (): void {
        $this->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'new_tag' => '']);

        expect(tagsOfPage($this->page))->toBe([]);
    });

    it('keeps the tags for a form without the list', function (): void {
        $basics = $this->basics;
        unset($basics['tags_sent']);

        $this->put('made-cms/pages/'.$this->page->id, [...$basics, 'new_tag' => 'Zomer']);

        expect(tagsOfPage($this->page))->toBe(['Archief'])
            ->and(Tag::query()->count())->toBe(1);
    });

    it('refuses a new tag with a name that is too long, and saves nothing', function (): void {
        $this->from('/made-cms/pages/'.$this->page->id)
            ->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'title' => 'Neem contact op', 'new_tag' => str_repeat('a', 41)])
            ->assertRedirect('/made-cms/pages/'.$this->page->id)
            ->assertSessionHasErrors(['new_tag' => 'Houd de naam van een tag op hooguit 40 tekens.']);

        expect($this->page->refresh()->title)->toBe('Contact')
            ->and(tagsOfPage($this->page))->toBe(['Archief']);
    });

    it('refuses a choice that is no list of tags', function (): void {
        $this->from('/made-cms/pages/'.$this->page->id)
            ->put('made-cms/pages/'.$this->page->id, [...$this->basics, 'tags' => 'Actie'])
            ->assertSessionHasErrors(['tags' => 'Kies tags uit de lijst.']);

        expect(tagsOfPage($this->page))->toBe(['Archief']);
    });
});

describe('the overview page of a collection', function (): void {
    beforeEach(function (): void {
        useCollections();
    });

    it('takes its articles along to its new address and sends visitors of a published article on', function (): void {
        servePages();
        $overview = newsOverview();
        Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);

        $this->put('made-cms/pages/'.$overview->id, ['title' => 'Nieuws', 'slug' => 'actueel', 'parent_id' => '', 'in_menu' => '1', 'type' => 'nieuwsoverzicht'])
            ->assertRedirect('/made-cms/pages/'.$overview->id.'#made-cms-basis');

        $this->get('/nieuws/open-dag')->assertStatus(301)->assertRedirect('/actueel/open-dag');
        $this->get('/actueel/open-dag')->assertOk()->assertSeeText('Pagina: Open dag');
    });

    it('refuses the overview type for a second page', function (): void {
        newsOverview();
        $blog = Page::factory()->at('/blog')->create(['title' => 'Blog', 'slug' => 'blog']);

        $this->from('/made-cms/pages/'.$blog->id)
            ->put('made-cms/pages/'.$blog->id, ['title' => 'Blog', 'slug' => 'blog', 'parent_id' => '', 'in_menu' => '1', 'type' => 'nieuwsoverzicht'])
            ->assertSessionHasErrors(['type' => 'Een andere pagina heeft die soort al. De berichten staan onder één pagina.']);

        expect($blog->refresh()->type)->toBeNull();
    });

    it('keeps the type of the overview page while articles hang under it', function (): void {
        $overview = newsOverview();
        Page::factory()->article($overview)->at('/nieuws/open-dag')->create();

        $this->from('/made-cms/pages/'.$overview->id)
            ->put('made-cms/pages/'.$overview->id, ['title' => 'Nieuws', 'slug' => 'nieuws', 'parent_id' => '', 'in_menu' => '1', 'type' => 'landing'])
            ->assertSessionHasErrors(['type' => 'Onder deze pagina staan berichten. Zolang die er staan, houdt hij deze soort.']);

        expect($overview->refresh()->type)->toBe('nieuwsoverzicht');
    });
});
