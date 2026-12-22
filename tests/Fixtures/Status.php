<?php

declare(strict_types=1);

namespace Ruvelo\Model\Tests\Fixtures;

enum Status: string
{
    case Active = 'active';
    case Closed = 'closed';
}
