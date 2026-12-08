<?php

declare(strict_types=1);

return [
    // The news screen: every article of the site in one list.
    'index' => [
        'intro' => 'Every article of your site, newest first. What you publish shows on :path by itself. You write the text on the site itself; here you see how your articles stand.',
        'intro_no_page' => 'Every article of your site, newest first. You write the text on the site itself; here you see how your articles stand.',
        'on_site' => 'News on the site',
        'on_site_label' => 'News on the site, :path, opens in a new tab',
        'heading' => 'All articles',
        'search' => 'Find an article',
        'search_placeholder' => 'Search by title or address',
        'empty' => 'There are no articles yet.',
        'edit_label' => 'Edit :title on the site',
        'when' => 'Appeared or changed:',
        'more' => 'Show more',
        'shown' => ':shown of :total shown',
        // The cards above the list.
        'state' => [
            'label' => 'State of affairs',
            'live' => '{1} article live|[0,*] articles live',
            'live_last' => 'the latest on :day',
            'live_none' => 'nothing published yet',
            'planned' => 'scheduled',
            'planned_next' => 'appears :moment',
            'planned_none' => 'nothing scheduled',
            'changes' => 'with changes in draft',
            'changes_never' => '{1} 1 never published|[0,*] :count never published',
            'changes_live' => '{1} 1 live with changes|[0,*] :count live with changes',
            'changes_none' => 'everything is published',
            'attention' => '{1} needs attention|[0,*] need attention',
            'attention_none' => 'nothing needs attention',
        ],
    ],
    // The word of the pill of an article (ArticleState), also the options of the list Status.
    'state' => [
        'live' => 'Live',
        'planned' => 'Scheduled',
        'draft' => 'Draft',
    ],
    'groups' => [
        'upcoming' => 'Not on the site yet',
        'upcoming_hint' => 'What is ready and what you are working on. Visitors do not see this yet.',
        'upcoming_empty' => 'Everything is on the site.',
        'live' => 'On the site',
        'live_hint' => 'Newest first, as on :path.',
        'live_hint_no_page' => 'Newest first.',
        'live_empty' => 'No article on the site yet.',
        'found' => 'Found',
        'found_hint' => 'What is not on the site yet first, then the newest.',
        'articles' => '{1} article|[0,*] articles',
    ],
    // The search and the filters; the words they share with the pages screen are in pages.filters.
    'filters' => [
        'lists' => [
            'status' => 'Status',
        ],
        'notes' => [
            'status' => 'Draft: never published.',
        ],
        'count' => '{1} :found of 1 article|[0,*] :found of :total articles',
        // Only for a screen reader, without a search.
        'all' => '{1} 1 article|[0,*] All :total articles',
        'none' => 'No articles with these filters.',
        'none_hint' => 'No article matches everything at once. Remove a filter, or start again.',
    ],
    // What a row says of an article that is not on the site, or whose changes are planned.
    'notes' => [
        'planned' => 'appears :moment',
        'changes_planned' => 'changes appear :moment',
    ],
    // Before a page lists the articles.
    'setup' => [
        'heading' => 'First a page for your news',
        'text' => 'Your articles are on the site under one page, such as /news. That page has the type :type. Make it now, or give a page that exists that type under The basics.',
        'create' => 'New page',
        'pages' => 'To Pages',
    ],
];
