<?php

namespace App\Payments;

use RuntimeException;

/** L'agrégateur ne répond pas ou refuse la demande. Le message ne contient jamais de clé. */
class GatewayException extends RuntimeException
{
}
