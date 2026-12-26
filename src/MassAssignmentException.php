<?php

declare(strict_types=1);

namespace Ruvelo\Model;

use RuntimeException;

/**
 * Thrown by fill() when a model guards everything (`$guarded = ['*']`) and
 * nothing is fillable. Jenssegers\Model\MassAssignmentException is this class.
 */
class MassAssignmentException extends RuntimeException {}

// The old name is defined here, with the class, and not only in legacy/: a
// `catch` never autoloads, so `catch (\Jenssegers\Model\MassAssignmentException)`
// would miss what fill() throws if nothing had loaded the alias yet.
if (! class_exists('Jenssegers\Model\MassAssignmentException', false)) {
    class_alias(MassAssignmentException::class, 'Jenssegers\Model\MassAssignmentException');
}
