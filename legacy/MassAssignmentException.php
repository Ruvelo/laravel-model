<?php

declare(strict_types=1);
use Ruvelo\Model\MassAssignmentException;

// jenssegers/model's exception is this package's: `catch` blocks written for
// either name catch what fill() throws.
class_alias(MassAssignmentException::class, 'Jenssegers\Model\MassAssignmentException');
