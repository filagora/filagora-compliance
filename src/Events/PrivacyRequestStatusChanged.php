<?php

declare(strict_types=1);

namespace Filagora\Compliance\Events;

use Filagora\Compliance\Enums\PrivacyRequestStatus;
use Filagora\Compliance\Models\PrivacyRequest;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A request moved from one status to another. By default the requester is emailed.
 *
 * `$requesterEmail` is set only when the person's address is no longer on their account: an
 * erasure anonymises it, so it is read first and carried here, and the mail goes to it. Null
 * means write to the request's user as usual.
 */
final class PrivacyRequestStatusChanged
{
    use Dispatchable;

    public function __construct(
        public readonly PrivacyRequest $request,
        public readonly PrivacyRequestStatus $from,
        public readonly PrivacyRequestStatus $to,
        public readonly ?string $requesterEmail = null,
    ) {}
}
