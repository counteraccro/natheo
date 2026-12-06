<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Actions du journal propres aux pages
 */

namespace App\Enum\Admin\Content\Page;

enum PageLogAction: string
{
    case ARCHIVE = 'archive';

    case PUBLISH = 'publish';

    case SUBMIT = 'submit';

    case WITHDRAW = 'withdraw';

    case APPROVE = 'approve';

    case REFUSE = 'refuse';
}
