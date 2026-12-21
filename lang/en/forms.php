<?php

declare(strict_types=1);

return [
    // What a visitor reads right under a field whose answer does not fit; it never names the field.
    'answers' => [
        'empty' => 'Please fill in this field.',
        'nothing_selected' => 'Please make a choice.',
        'nothing_chosen' => 'Please choose one of the options.',
        'not_ticked' => 'Please tick the box to continue.',
        'too_long' => 'Please use at most :max characters.',
        'postcode_invalid' => 'Please enter a Dutch postcode, such as 1234 AB.',
        'url_invalid' => 'Please enter a web address, such as https://example.org.',
        'email_invalid' => 'Please enter a valid email address, such as name@example.org.',
        'emails_differ' => 'The two email addresses are not the same.',
        'phone_invalid' => 'Please enter a phone number, with only digits, spaces or a plus.',
        'dutch_phone_invalid' => 'Please enter a Dutch phone number, such as 06 12345678.',
        'not_a_number' => 'Please enter a number.',
        'not_whole' => 'Please enter a whole number.',
        'thousands_separator' => 'Please enter the number without a point, like 1000.',
        'out_of_range' => [
            'between' => 'Please enter a number from :min to :max.',
            'from' => 'Please enter a number of :min or more.',
            'until' => 'Please enter a number of :max or less.',
        ],
        'date_invalid' => 'Please enter a valid date.',
        'too_early' => [
            'today' => 'Please choose today or a later day.',
            'tomorrow' => 'Please choose tomorrow or a later day.',
            'week' => 'Please choose a day a week from now or later.',
        ],
        'too_late' => [
            'today' => 'Please choose today or an earlier day.',
            'month' => 'Please choose a day within a month.',
            'year' => 'Please choose a day within a year.',
        ],
        'other_missing' => 'Please fill in what you mean by Other.',
        'too_few_chosen' => 'Please choose at least :min.',
        'too_many_chosen' => 'Please choose at most :max.',
        // The sign before the decimals of a number in a sentence.
        'decimal' => '.',
    ],
    // How an answer reads in the mail of a submission, where the kind of the field needs a word.
    'answer_texts' => [
        'yes' => 'Yes',
        'no' => 'No',
        'other' => 'Other: :answer',
    ],
];
