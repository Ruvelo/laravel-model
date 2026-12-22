<?php

declare(strict_types=1);

namespace Jenssegers\Model;

/**
 * jenssegers/model's base class, kept as it behaved: casts listed in $casts
 * only, the cast types it knew, get…Attribute()/set…Attribute() accessors,
 * and toArray() leaving cast objects and collections as they are.
 *
 * Extend Ruvelo\Model\Model instead for casts(), date, enum and decimal casts,
 * and Attribute::make() accessors, as Eloquent has them.
 */
abstract class Model extends \Ruvelo\Model\Model
{
    protected function keepsLegacyBehaviour(): bool
    {
        return true;
    }
}
