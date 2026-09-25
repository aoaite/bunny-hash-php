<?php

namespace Aoaite\BunnyHash\Exceptions;

use ArithmeticError;

/**
 * Thrown by reverse() when a hash cannot be decoded.
 *
 * Extends ArithmeticError so callers catching the 1.x error type keep working.
 */
class InvalidHashException extends ArithmeticError
{
}
