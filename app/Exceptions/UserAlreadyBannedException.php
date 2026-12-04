<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

/**
 * @property-read string $message
 */
final class UserAlreadyBannedException extends Exception {}
