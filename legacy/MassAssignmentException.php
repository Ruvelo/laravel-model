<?php

declare(strict_types=1);
use Ruvelo\Model\MassAssignmentException;

// jenssegers/model's exception is this package's. Loading the class defines
// the alias (see src/MassAssignmentException.php), so `catch` blocks written
// for either name catch what fill() throws.
class_exists(MassAssignmentException::class);
