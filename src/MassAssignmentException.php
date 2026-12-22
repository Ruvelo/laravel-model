<?php

declare(strict_types=1);

namespace Ruvelo\Model;

use RuntimeException;

/**
 * Thrown by fill() when a model guards everything (`$guarded = ['*']`) and
 * nothing is fillable. Jenssegers\Model\MassAssignmentException is this class.
 */
class MassAssignmentException extends RuntimeException {}
