<?php

namespace DearYou\Modules\Auth\App\Http;


use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Shared\App\Http\Controller;
use Web\API\Problem;


/**
 * HTTP translation of the Auth domain failures (RFC 9457 problems).
 */
final class Failures
{
   /**
    * Translate a domain failure into its problem.
    */
   public static function translate (Failure $Failure): Problem
   {
      [$status, $detail] = match ($Failure) {
         Failure::EmailTaken => [409, 'This e-mail is already registered.'],
         Failure::InvalidCredentials => [401, 'Invalid e-mail or password.'],
         Failure::InvalidRefreshToken => [401, 'The refresh token is invalid or expired.'],
         Failure::RefreshTokenReused => [401, 'Refresh token reuse detected: every session of this account was revoked.'],
         Failure::Unauthenticated => [401, 'A valid access token is required.'],
      };

      // :
      return Controller::fail($status, $Failure->value, $detail);
   }
}
