<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Why the screen Redirects proposes a destination for a dead door (SuggestRedirectTarget).
 */
enum RedirectSuggestionReason: string
{
    /** An address above it, or the address itself, had a page that moved, was removed or came from the former site. */
    case FormerAddress = 'former_address';

    /** Bots look for it: the proposal is to ignore it. */
    case BotPath = 'bot_path';

    /** A published page has the same name, also without the extension of a former site. */
    case SameName = 'same_name';

    /** A published page has a name that looks like it, with the same numbers. */
    case SimilarName = 'similar_name';

    /** The published page above the address. */
    case Above = 'above';

    /** Nothing nearer: the home page. */
    case Home = 'home';
}
