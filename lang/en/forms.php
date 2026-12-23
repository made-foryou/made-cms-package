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
    // The kind of a field, as an editor reads it.
    'kinds' => [
        'short_text' => 'Short text',
        'long_text' => 'Long text',
        'email' => 'Email address',
        'phone' => 'Phone number',
        'number' => 'Number',
        'date' => 'Date',
        'choice' => 'One choice',
        'choices' => 'More choices',
        'select' => 'Dropdown list',
        'checkbox' => 'Checkbox',
    ],
    // What an editor begins a new form with (design Formulieren 9.1). Visitors read the labels of the fields.
    'starts' => [
        'question' => [
            'name' => 'A question or message',
            'text' => 'For contact and general questions.',
            'fields' => [
                'name' => 'Name',
                'email' => 'Email address',
                'message' => 'Message',
            ],
        ],
        'application' => [
            'name' => 'A registration or request',
            'text' => 'To request something or take part.',
            'fields' => [
                'name' => 'Name',
                'email' => 'Email address',
                'phone' => 'Phone number',
                'remark' => 'Remark',
            ],
        ],
    ],

    // The form on the site, as a visitor reads it.
    'visitor' => [
        'optional' => '(optional)',
        'again' => ':label, once more',
        'other' => 'Something else, namely',
        'select' => 'Choose one',
        'link' => '(read more)',
        'counter' => [
            // Without a script; with one the text below, which puts the number of characters in :count.
            'limit' => 'At most :max characters.',
            'text' => ':count of :max characters',
        ],
        'submit' => 'Send',
        'thanks' => 'Thank you! Your form has been sent.',
        'refused' => 'Not everything is filled in correctly. Check the fields.',
        'closed' => 'This form is closed.',
        // Above what the visitor filled in, as text.
        'just_closed' => 'This form has just closed. What you filled in has not been sent:',
        'just_closed_empty' => 'This form has just closed. Nothing has been sent.',
        'expired' => 'This page was open for too long. Send the form once more.',
        'throttled' => '{1} This form has just been sent too often. Try again in 1 minute.|[2,*] This form has just been sent too often. Try again in :count minutes.',
    ],

    // The screen Formulieren in the CMS (design Formulieren 1.1).
    'screen' => [
        'title' => 'Forms',
        'intro' => 'What visitors send through your site, and what happens with it then.',
        'list' => 'All forms',
        'empty' => [
            'heading' => 'No forms yet',
            'what' => 'With a form, visitors send you something through your site, such as a question or a registration.',
            'who' => 'The developer of your site sets up a form; after that you see here how it stands.',
        ],
        'cards' => [
            'label' => 'How things stand',
            'open' => '{1} form open|[0,*] forms open',
            'all_open' => 'nothing closed or in draft',
            'closed' => ':count closed',
            'drafts' => '{1} 1 draft|[2,*] :count drafts',
            'received' => '{1} submission in :month|[0,*] submissions in :month',
            'received_by' => '{0} nothing came in yet|{1} from 1 form|[2,*] from :count forms',
            'attention' => '{1} asks for attention|[0,*] ask for attention',
            'no_attention' => 'no mail waits',
            'reasons' => [
                'held' => 'mail waits',
                'no_address' => 'mails nobody',
            ],
        ],
        'groups' => [
            'noun' => '{1} form|[0,*] forms',
            'none_open' => 'No form is open.',
            'open' => [
                'name' => 'Open',
                'hint' => 'Visitors can fill these in now. The one that got something last is on top.',
            ],
            'rest' => [
                'name' => 'Closed or draft',
                'hint' => 'These take nothing now.',
            ],
        ],
        'states' => [
            'open' => 'Open',
            'closed' => 'Closed',
            'draft' => 'Draft',
        ],
        'fields' => '{0} no fields|{1} 1 field|[2,*] :count fields',
        'from_code' => 'from the code of your site',
        'made_by' => 'made by :name on :date',
        'made_on' => 'made on :date',
        'closed_since' => 'closed since :date',
        'received' => '{0} No submissions yet|{1} 1 submission|[2,*] :count submissions',
        'last' => 'last one :date',
        'steps' => [
            'then' => 'Then',
            'mail' => 'Mail to :address',
            'confirmation' => 'Confirmation to the sender',
        ],
        'held' => [
            'waiting' => '{1} 1 submission waits to be sent.|[2,*] :count submissions wait to be sent.',
            'last_attempt' => 'The last attempt was :moment.',
            'not_tried' => 'Mailing was not tried yet.',
            'tries_again' => 'The CMS tries again by itself.',
            'scheduler_stopped' => 'The scheduler of your site does not run, so nothing tries again by itself. Ask the developer of your site to look at it.',
            'reasons' => [
                'no_address' => 'There was no address to mail to.',
                'no_connection' => 'The mail server could not be reached.',
                'refused' => 'The mail server refused the mail.',
                'other' => 'Mailing failed.',
            ],
        ],
        'no_recipient' => [
            'heading' => 'This form mails nobody.',
            'text' => 'It has no address of its own and there is no default address. What comes in now keeps waiting.',
            'held' => 'Without an address the CMS cannot send them.',
        ],
        'resend' => 'Send again',
        'resend_label' => 'Send the waiting submissions of :form again',
        'done' => [
            'sent' => '{1} 1 submission sent.|[2,*] :count submissions sent.',
            'failed' => 'Sending did not work.',
            'rest_failed' => 'The rest did not work.',
            'busy' => 'The CMS is sending already. Look again in a few minutes.',
            'nothing' => 'There was nothing left to send.',
        ],
        'mail_stays' => [
            'heading' => 'Your site sends no mail.',
            'text' => 'What visitors send reaches nobody and is not kept either. Ask the developer of your site to set up its mail.',
        ],
        'default_address' => 'A form without an address of its own mails to :address.',
        'default_address_none' => 'There is no default address: a form only opens with an address of its own.',
    ],

    // Nieuw formulier: a draft in three steps (design Formulieren 9.1–9.5). Its texts promise only what the CMS does now.
    'new' => [
        'title' => 'New form',
        'step' => 'Step :current of :total',
        'next' => 'Next',
        'back' => 'Back',
        'cancel' => 'Never mind',
        // The name of the form in a heading while it has none.
        'unnamed' => 'this form',
        'kind' => [
            'heading' => 'What kind of form are you making?',
            'intro' => 'Give it a name and choose what to begin with.',
            'name' => 'Name',
            'name_placeholder' => 'For example: Rent the hall',
            'name_hint' => 'Visitors see the name in the confirmation they get by mail. It is not on the page itself.',
            'start' => 'Begin with',
            'purpose' => 'What do you ask these details for?',
            'purpose_placeholder' => 'For example: To answer your question.',
            'purpose_hint' => 'One sentence, in plain words. Visitors read it in the confirmation. You can also do this later.',
        ],
        'fields' => [
            'heading' => 'What do you ask in :form?',
            'intro' => 'These are the fields of your form. If they do not fit, begin with something else in the previous step.',
            'list' => 'The fields, in the order of the form',
            'required' => 'required',
            'optional' => 'not required',
        ],
        'after' => [
            'heading' => 'What happens with a submission?',
            'intro' => 'Choose who gets the mail and what the visitor sees after sending.',
        ],
        'submit' => 'Make the form',
        'busy' => 'Making the form…',
        'draft' => 'You make a draft. Visitors do not see it yet.',
    ],
    // What happens with a submission: the last step of a new form.
    'settings' => [
        'mail' => [
            'heading' => 'Mailing',
            'intro' => 'Every submission goes to a mailbox at once. The CMS writes that mail itself.',
            'label' => 'To which address?',
            'default' => 'If you leave this empty, it goes to the default address: :address.',
            'no_default' => 'Your site has no default address, so fill in an address here.',
            'held' => 'If a mail does not arrive, the CMS holds the submission for at most :days days.',
        ],
        'confirmation' => [
            'heading' => 'Confirmation to the sender',
            'label' => 'Send the sender a confirmation',
            'hint' => 'To the address from the field Email address. What the visitor filled in is not in it.',
            'subject' => 'Subject',
        ],
        'thanks' => [
            'heading' => 'After sending',
            'message' => 'A thank-you text on the same page',
            'page' => 'Send on to a page',
            'message_label' => 'What the visitor reads then',
            'message_hint' => 'If you leave this empty, the visitor reads: “:text”',
            'page_label' => 'To which page?',
            'page_none' => 'Choose a page',
            'page_choice' => ':title · :path',
            'page_draft' => ':title · :path (draft)',
            'page_hint' => 'If that page is not on the site, the visitor reads the default thank-you text.',
        ],
    ],
    // Klaar, once right after a form was made.
    'created' => [
        'eyebrow' => 'Made',
        'heading' => ':form is ready as a draft.',
        'recipient' => 'What visitors send will go to :address.',
        'hidden' => 'Visitors do not see the form yet.',
        'back' => 'To Forms',
    ],
    'errors' => [
        'name_missing' => 'First give the form a name. Then you can go on.',
        'name_too_long' => 'Use at most :max characters.',
        'start_missing' => 'Choose what to begin with.',
        'purpose_too_long' => 'Use at most :max characters.',
        'address_missing' => 'Fill in an email address. Your site has no default address.',
        'address_invalid' => 'This is not an email address mail can go to.',
        'after_sending_missing' => 'Choose what the visitor sees after sending.',
        'thanks_too_long' => 'Use at most :max characters.',
        'thanks_page_missing' => 'Choose a page.',
        'thanks_page_gone' => 'This page does not exist any more. Choose another.',
    ],
];
