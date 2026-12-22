<?php

declare(strict_types=1);

namespace Ruvelo\Model\Tests\Fixtures;

use Jenssegers\Model\Model;

class DynamicFillable extends Model
{
    public array $allowed = ['name'];

    public function getFillable()
    {
        return $this->allowed;
    }
}
