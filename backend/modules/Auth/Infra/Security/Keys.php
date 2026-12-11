<?php

namespace DearYou\Modules\Auth\Infra\Security;


use function strlen;
use RuntimeException;

use Bootgly\API\Security\JWT;
use DearYou\Modules\Shared\Infra\Configs;


/**
 * Per-worker access token signer/verifier (HS256, secret from `AUTH_JWT_SECRET`).
 */
final class Keys
{
   // * Metadata
   private static null|JWT $JWT = null;


   /**
    * Load the signer once per worker.
    *
    * @throws RuntimeException When the secret is missing or shorter than 32 bytes.
    */
   public static function load (): JWT
   {
      // ?:
      if (self::$JWT !== null) {
         return self::$JWT;
      }

      $secret = (string) (Configs::read('auth')?->JWT->Secret->get() ?? '');
      // ?
      if (strlen($secret) < 32) {
         throw new RuntimeException('AUTH_JWT_SECRET must be set with at least 32 bytes (openssl rand -hex 32).');
      }

      // :
      return self::$JWT = new JWT($secret);
   }
}
