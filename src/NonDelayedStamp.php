<?php

declare(strict_types=1);

namespace webignition\SymfonyMessengerDelayMiddleware;

use Symfony\Component\Messenger\Stamp\StampInterface;

class NonDelayedStamp implements StampInterface {}
