<?php

declare(strict_types=1);

return [
    // The news screen: every article of the site in one list.
    'index' => [
        'intro' => 'Every article of your site, newest first. What you publish shows on :path by itself. You write the text on the site itself; here you create articles and see how they stand.',
        'intro_no_page' => 'Every article of your site, newest first. You write the text on the site itself; here you see how your articles stand.',
        'on_site' => 'News on the site',
        'on_site_label' => 'News on the site, :path, opens in a new tab',
        'new' => 'New article',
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
            // The reasons that differ from those of the pages screen (pages.index.state.reasons).
            'reasons' => [
                'image_without_alt' => 'photos in the text without an alt text',
                'article_photo_without_alt' => 'photo without an alt text',
            ],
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
    // New article (design 5.1–5.5): the title and the address, then what visitors see in the list, then Done.
    'new' => [
        'title' => 'New article',
        'step' => 'Step :current of :total',
        'name' => [
            'heading' => 'What is the article called?',
            'intro' => 'The title stands above the article, in the list and in Google. We make the address from it.',
            'label' => 'Title',
            'placeholder' => 'For example: Open day on Sunday 28 September',
            'address' => 'The address becomes',
            'adjust' => 'Adjust it yourself',
            'slug' => 'Last part of the address',
            'slug_hint' => 'Lowercase letters, digits and dashes. Left empty, it is made from the title.',
        ],
        'listing' => [
            'heading' => 'What do visitors see in the list?',
            'intro' => 'A photo and one or two sentences for the list of articles on :path. Both may stay empty.',
            'sketch' => 'This is roughly how the article stands in the list on :path. The site decides how the list looks exactly.',
            'sketch_date' => 'Appears on publication',
            'sketch_no_summary' => 'Without a summary the list shows the opening of the text.',
            'summary' => 'Summary',
            'summary_placeholder' => 'One or two sentences: what is the article about?',
            'count' => ':count of :limit characters.',
            'count_empty' => 'Empty: the list then shows the opening of the text.',
            'count_long' => ':count of :limit characters. That is too long: make it shorter.',
        ],
        // The photo field (Http\Cms\PhotoField): the photo of the article in the list of the site.
        'photo' => [
            'label' => 'Photo',
            'hint' => '',
            'empty' => 'Drag a photo here, or choose one. Landscape works best.',
            'meta' => ':meta · from folder :folder',
            'alt' => 'Alt: :alt',
            'no_alt' => 'Alt: missing',
            'decorative' => 'Alt: decorative',
            'pick' => 'Choose from Media',
            'upload' => 'Upload a photo',
            'crop' => 'Crop',
            'remove' => 'Remove the photo',
            'cancel' => 'Cancel',
            'notices' => [
                'unusable_title' => 'This photo cannot go with the article.',
                'alt_title' => 'The alt text is missing.',
                'alt' => 'Fill it in under Media, then it holds everywhere.',
                'alt_crop' => 'Fill it in under Crop, then it holds everywhere.',
                'alt_alt_texts' => 'Fill it in under Alt texts, then it holds everywhere.',
                'alt_link' => 'Fill in the alt text',
                'failed_title' => 'This photo cannot go with the article.',
                'failed' => '',
            ],
        ],
        'next' => 'Next',
        'back' => 'Back',
        'cancel' => 'Never mind',
        'submit' => 'Create the article',
        'draft' => 'You create a draft. Visitors see nothing yet.',
        'waiting' => 'You can create the article once the upload is done.',
    ],
    // Done: once, right after the steps.
    'created' => [
        'eyebrow' => 'Created',
        'heading' => 'Your article is ready, still without text and not visible yet.',
        'text' => '“:title” is a draft at :path. Visitors see it only once you publish or schedule it.',
        'missing' => [
            'photo' => 'No photo yet.',
            'summary' => 'No summary yet.',
            'both' => 'No photo and no summary yet.',
            'photo_text' => 'The list will show an empty area where the photo belongs. You choose a photo with the article, under In the list.',
            'summary_text' => 'The list will show the opening of your text. You can write one with the article, under In the list.',
            'both_text' => 'The list will show an empty area where the photo belongs, with the opening of your text below it. You add them with the article, under In the list.',
        ],
        'tip' => [
            'heading' => 'What is handiest now',
            'text' => 'Open the article on the site and fill it with strips: text, photos and buttons. Press Publish when it is right. Rather put it online later? Then choose Schedule.',
            'with_strips' => 'Open the article on the site: it already starts with :strips. Write your text and press Publish when it is right. Rather put it online later? Then choose Schedule.',
        ],
        'and' => ' and ',
        'write' => 'Write it on the site now',
        'open' => 'To the article',
        'later' => 'Later',
    ],
    // The screen of one article: only the words that differ from the screen of a page (pages.show), through CardWords.
    'show' => [
        'basics' => [
            'caption' => 'what the article is and where it is',
            'unsaved' => 'Not saved',
            'saved' => 'Saved',
        ],
        'title' => [
            'label' => 'Title',
            'hint' => 'Shown above the article, in the list and in Google.',
        ],
        'slug' => [
            'hint' => 'The last part of the address. Left empty, it is made from the title.',
            'hint_published' => 'The last part of the address. Change it and the old address sends visitors on by itself.',
        ],
        'author' => [
            'label' => 'Writer',
            'hint' => 'Who wrote the article. By default whoever created it.',
            'choose' => 'Choose a writer',
            'no_access' => ':name (no longer opens News)',
        ],
        'listing' => [
            'heading' => 'In the list',
            'caption' => 'how it shows on :path',
            'planned' => 'Appears on :date',
            'unsaved' => 'Not saved',
            'saved' => 'Saved',
            'waiting' => 'You can save once the upload is done.',
        ],
        'author_shown' => [
            'label' => 'Show the writer with the article',
            'hint' => 'When this is on, visitors see the name with the article.',
        ],
        'attention' => [
            'heading' => 'How it is doing',
            'empty' => 'Nothing needs attention. It is in good shape.',
            'reasons' => [
                'publication_failed' => [
                    'meta' => 'A strip stopped it; the draft is still there.',
                ],
                'publication_overdue' => [
                    'action' => 'See it at News',
                ],
                'image_without_alt' => [
                    'title' => '{1} Photo in the text without an alt text|[2,*] :count photos in the text without an alt text',
                    'short' => '{1} photo in the text without an alt text|[2,*] :count photos in the text without an alt text',
                    'unnamed' => 'A photo in this article',
                ],
                'many_h1' => [
                    'meta' => 'In :names. One per article is enough; make the others an H2.',
                ],
                'empty' => [
                    'action' => 'Fill it on the site',
                ],
                'article_photo_missing' => [
                    'title' => 'No photo yet',
                    'meta' => 'The list of articles and the article itself show one.',
                    'action' => 'Choose one below',
                    'short' => 'no photo yet',
                ],
                'article_photo_without_alt' => [
                    'title' => 'Photo without an alt text',
                    'meta' => 'The photo of the article. Google and screen readers cannot tell what is on it.',
                    'action' => 'Fill it in at Media',
                    'action_alt_texts' => 'Fill in at Alt texts',
                    'action_list' => 'See the photo below',
                    'short' => 'photo without an alt text',
                ],
                'article_summary_missing' => [
                    'title' => 'No summary yet',
                    'meta' => 'The list on the site shows the start of the text instead.',
                    'action' => 'Write one below',
                    'short' => 'summary empty',
                ],
                'unpublished_changes' => [
                    'title' => 'Changes in draft',
                    'meta' => 'Visitors still see the version before, until you publish.',
                    'action' => 'Review and publish on the site',
                    'short' => 'changes in draft',
                ],
            ],
        ],
        'strips' => [
            'heading' => 'What is in it',
            'intro' => 'The title, the writer and the photo are changed here, not on the site.',
            'empty' => 'There are no strips in it yet. You add them on the site itself.',
            'hint' => 'Texts, photos and buttons in the article are changed on the site itself, where you see at once what they do. Adding or removing strips is done there too.',
        ],
        'meta' => [
            'heading' => 'How Google sees it',
            'preview' => 'How Google shows the article, roughly',
            'preview_empty' => 'Google now picks a piece of text from the article itself, because the description is empty.',
            'description' => [
                'placeholder' => 'Two sentences about this article, with the words people search for.',
            ],
            'indexable' => [
                'label' => 'Google may show it',
                'hint' => 'Off means noindex: the article stays reachable, but leaves the search results.',
            ],
        ],
        'share' => [
            'source_link' => 'How Google sees it',
            'noindex' => 'Sharing works even when Google may not show this article. The switch in How Google sees it is about search results only.',
            'notices' => [
                'default' => 'This article uses the default image of the site. Choose an image of its own to change that.',
                'none' => 'This article has no image and the site has no default image. A shared link then shows only the title and the description, without a picture. Choose an image to change that.',
                'failed' => 'The image of this article did not change.',
            ],
        ],
        'summary' => [
            'attention_hint' => 'Listed at the top under “How it is doing”.',
            'empty_hint' => 'Fill it on the site and publish it.',
            'facts' => 'About the article',
            'line' => [
                'live' => 'Live since :date.',
                'live_unknown' => 'Live.',
                'planned' => 'Appears :moment.',
                'draft' => 'Draft: not on the site yet.',
            ],
            'state' => 'Status',
            'dated' => 'Appeared',
            'appears' => 'Appears',
            'not_chosen' => 'not chosen yet',
            'unknown' => 'unknown',
            'author' => [
                'label' => 'Writer',
                'hidden' => ':name (not shown)',
                'none' => 'nobody',
            ],
            'photo' => [
                'label' => 'Photo',
                'with_alt' => 'yes, with an alt text',
                'without_alt' => 'yes, without an alt text',
                'none' => 'none yet',
            ],
            'note' => 'Fields are saved per card and hold at once. The text of the article is edited on the site; it goes live only with “Publish”.',
        ],
    ],
    'errors' => [
        'title_required' => 'Give the article a title first. You can always change it later.',
        'title_long' => 'Keep the title shorter than 120 characters.',
        'slug_invalid' => 'An address consists of lowercase letters, digits and dashes, like open-day.',
        'slug_long' => 'Keep the address to 120 characters at most. A letter like ß or щ counts as more characters in it.',
        'path_taken' => 'Another page or article already has that address.',
        'path_taken_free' => 'Another page or article already has that address. We filled in a free one: create the article with it, or change it.',
        'path_long' => 'The whole address would get longer than 255 characters. Choose a shorter address.',
        'photo_invalid' => 'Choose a photo from Media.',
        'photo_gone' => 'This photo is no longer in Media. Choose another one.',
        'photo_kind' => 'This file is no image. Choose a photo.',
        'photo_svg' => 'An svg cannot go with an article: apps do not show it with a shared link. Choose a photo, such as jpg, png or webp.',
        'summary_long' => 'Keep the summary to :limit characters at most, as much as Google shows of a description.',
        'title_empty' => 'Give the article a title.',
        'path_taken_proposed' => 'That address already belongs to another page or article. We filled in a free address: save it like this, or change it.',
        'author_invalid' => 'Choose a writer from the list.',
    ],
];
