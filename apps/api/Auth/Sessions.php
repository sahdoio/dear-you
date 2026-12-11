<?php

namespace DearYou\Auth;


use function time;
use SensitiveParameter;

use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\API\Security\JWT;
use Bootgly\API\Security\Tokens\Theft;
use Bootgly\API\Security\Tokens\Trust;


/**
 * Device sessions — short-lived JWT access tokens plus rotating opaque
 * refresh tokens backed by the native `Trust` store (reuse ⇒ revoke all).
 */
class Sessions
{
   // * Config
   public private(set) JWT $JWT;
   public private(set) string $issuer;
   /** Access token lifetime (seconds). */
   public private(set) int $access;
   /** Refresh token lifetime (seconds). */
   public private(set) int $refresh;

   // * Data
   protected Trust $Trust;


   public function __construct (
      SQL|Transaction $Database,
      JWT $JWT,
      string $issuer = 'dear-you',
      int $access = 900,
      int $refresh = 2592000
   )
   {
      // * Config
      $this->JWT = $JWT;
      $this->issuer = $issuer;
      $this->access = $access;
      $this->refresh = $refresh;

      // * Data
      $this->Trust = new Trust($Database);
   }

   /**
    * Open a new device session for an account.
    */
   public function open (Account $Account): Grant
   {
      $Token = $this->Trust->issue($Account->id, $this->refresh);

      // :
      return new Grant(
         access: $this->sign($Account->id, $Account->email),
         refresh: $Token->value,
         expires: $this->access,
         user: $Account->id
      );
   }

   /**
    * Rotate a refresh token.
    *
    * @param string $email Fresh claim for the new access token, resolved by the caller.
    * @return null|Theft|Grant `null` = unknown/expired/malformed (or a benign
    *    retry inside the rotation grace); `Theft` = reuse detected, every
    *    session of the account was revoked.
    */
   public function renew (#[SensitiveParameter] string $token, callable $email): null|Theft|Grant
   {
      $Result = $this->Trust->rotate($token, $this->refresh);
      // ?
      if ($Result === null || $Result instanceof Theft) {
         return $Result;
      }

      $address = $email($Result->user);
      // ? Account vanished between issue and rotation
      if ($address === null) {
         $this->Trust->revoke($Result->user);

         return null;
      }

      // :
      return new Grant(
         access: $this->sign($Result->user, $address),
         refresh: $Result->value,
         expires: $this->access,
         user: $Result->user
      );
   }

   /**
    * Close one device session (idempotent).
    */
   public function close (#[SensitiveParameter] string $token): void
   {
      $this->Trust->forget($token);
   }

   /**
    * Close every device session of an account.
    */
   public function revoke (string $user): void
   {
      $this->Trust->revoke($user);
   }

   /**
    * Sign an access token.
    */
   private function sign (string $user, string $email): string
   {
      $now = time();

      // :
      return $this->JWT->sign([
         'iss' => $this->issuer,
         'sub' => $user,
         'email' => $email,
         'iat' => $now,
         'exp' => $now + $this->access,
      ]);
   }
}
