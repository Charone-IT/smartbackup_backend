<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a domain model is asked to perform a state transition that its
 * current state does not allow. Rendered as HTTP 409 Conflict.
 */
class InvalidStateTransitionException extends RuntimeException {}
