<?php

declare(strict_types=1);

// The screen Alt texts (design 9.2, 17.4, 17.5, 17.14).
return [
    'intro' => [
        'lead' => 'An alt text says what is on an image for whoever does not see it: visitors with a screen reader, and Google.',
        'missing' => '{1} One image has none yet.|[2,*] :count images have none yet.',
        'file_name' => '{1} One image has only its file name.|[2,*] :count images have only their file name.',
        'work' => 'You go through them here one by one; what you fill in holds wherever the image is.',
        'finished' => '{1} The image has one, or is marked decorative on purpose. There is nothing to do.|[2,*] All :count images have one, or are marked decorative on purpose. There is nothing to do.',
        'none' => 'There are no images in Media yet. Once you upload one, we ask its alt text at once.',
    ],
    'filters_label' => 'Which images you go through',
    'filters' => [
        'missing' => ':count without an alt text',
        'file_name' => ':count with only the file name',
        'described' => ':count with an alt text',
        'decorative' => ':count decorative',
        'all' => '{1} 1 image|[2,*] All :count images',
    ],
    'progress' => [
        'place' => 'Image :position of :total',
        'done' => ':done of :total done',
        'single' => 'Outside this round',
    ],
    'image' => [
        'places' => 'Used on',
        'around' => 'Text around it',
        'orphan' => [
            'title' => 'No page at all.',
            'folder' => 'It is in Media, in the folder :folder, but used nowhere.',
            'no_folder' => 'It is in Media, but used nowhere.',
            'text' => 'So there is no text around it to draw from either. An alt text is only needed once it is used somewhere; you can describe it now, or skip it.',
            'media' => 'View in Media',
            'media_hint' => 'There you can also remove it when it is no longer needed.',
        ],
    ],
    'panel' => [
        'heading' => 'What is on it?',
        'alt' => 'Alt text',
        'placeholder' => 'Describe what you see, as if you told it on the phone. Do not start with ‘image of’.',
        'count' => ':count / :limit',
        'meter' => [
            'empty' => 'Still empty.',
            'fits' => ':count of the :limit characters.',
            'long' => ':count characters: long. A screen reader reads it all; keep it to :limit.',
            'too_long' => ':count characters: too long. An alt text may be at most :max characters.',
            'decorative' => 'Decorative: screen readers pass it by.',
        ],
        'suggestion' => [
            'file_name' => 'Proposal from the file name',
            'use' => 'Use this proposal',
            'thin' => ':count characters — thin; better say who is on it and what happens.',
            'fits' => ':count characters — fits.',
        ],
        'none' => 'No proposal: the file name (:name) says nothing of what is on it. Look at the photo and the text around it, and write down what you would tell someone on the phone.',
        'decorative' => 'This image is decorative',
        'decorative_hint' => 'A mood picture or a pattern without information. Screen readers then pass it by; that is as good as a description.',
        'save_next' => 'Save and next',
        'save' => 'Save',
        'skip' => 'Skip',
        'saved' => 'The alt text of :name is live.',
        'saved_decorative' => 'The image :name is now decorative on the site.',
        'saved_missing' => 'The image :name now has no alt text.',
        'note' => [
            'none' => 'Holds once it is used somewhere on the site.',
            'one' => 'Holds on :page, the only place it is used.',
            'many' => '{2} Holds on both pages it is used on.|[3,*] Holds on all :count pages it is used on.',
        ],
    ],
    'next' => [
        'heading' => 'Next',
        'left' => '{1} 1 more, on the most pages first|[2,*] :count more, on the most pages first',
        'orphans' => '; images used nowhere last',
        'nowhere' => 'nowhere',
    ],
    'finished' => [
        'badge' => 'All in order',
        'heading' => 'Every image is described, or skipped on purpose.',
        'described' => '{0} No image has an alt text|{1} 1 image has an alt text|[2,*] :count images have an alt text',
        'decorative' => '{0} none is decorative.|{1} 1 is decorative.|[2,*] :count are decorative.',
        'hint' => 'Upload a new photo and we ask its alt text at once; forget it, and it is back at the top here.',
        'media' => 'To Media',
    ],
    'review' => [
        'heading' => 'Want to look one over?',
        'text' => '{1} The last one, with its alt text|[2,*] The last :count, with their alt text',
        'decorative' => 'Decorative — screen readers pass it by',
        'edit' => 'Edit',
        'edit_label' => 'Edit :name',
    ],
];
