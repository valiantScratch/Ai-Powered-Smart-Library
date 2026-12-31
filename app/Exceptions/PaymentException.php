<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Anything that stops a payment going through: the gateway is not
 * configured, it refused to open a session, or a callback failed
 * verification. Controllers catch this and turn it into a flash message.
 */
class PaymentException extends RuntimeException {}
