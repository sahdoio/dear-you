<?php

namespace DearYou\Modules\Auth\Infra\Security;


use function time;
use SensitiveParameter;

use Bootgly\API\Security\JWT;
use Bootgly\API\Security\Tokens\Theft;
use Bootgly\API\Security\Tokens\Trust;
use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Grant;
use DearYou\Modules\Auth\Domain\Ports\Tokens as TokensPort;
use DearYou\Modules\Auth\Domain\Rotation;
use DearYou\Modules\Shared\Infra\Configs;
use DearYou\Modules\Shared\Infra\Database;


/**
 * JWT access tokens + rotating opaque refresh tokens backed by the native
 * `Trust` store (reuse ⇒ every session of the owner is revoked).
 */
final class Tokens implements TokensPort
{
   // * Config
   private Database $Database;
   private JWT $JWT;
   private string $issuer;
   /** Access token lifetime (seconds). */
   private int $access;
   /** Refresh token lifetime (seconds). */
   private int $refresh;

   // * Metadata
   private Trust $Trust {
      get => new Trust($this->Database->Transaction);
   }


   public function __construct (
      Database $Database,
      JWT $JWT,
      string $issuer = 'dear-you',
      int $access = 900,
      int $refresh = 2592000
   )
   {
      // * Config
      $this->Database = $Database;
      $this->JWT = $JWT;
      $this->issuer = $issuer;
      $this->access = $access;
      $this->refresh = $refresh;
   }

   public static function load (Database $Database): Tokens
   {
      $Auth = Configs::read('auth');

      // :
      return new self(
         Database: $Database,
         JWT: Keys::load(),
         issuer: (string) ($Auth?->JWT->Issuer->get() ?? 'dear-you'),
         access: (int) ($Auth?->Access->TTL->get() ?? 900),
         refresh: (int) ($Auth?->Refresh->TTL->get() ?? 2592000)
      );
   }

   public function issue (Account $Account): Grant
   {
      $Token = $this->Trust->issue($Account->id, $this->refresh);

      // :
      return $this->grant($Account, $Token->value);
   }

   public function rotate (#[SensitiveParameter] string $token): Rotation|Failure
   {
      $Result = $this->Trust->rotate($token, $this->refresh);
      // ?
      if ($Result instanceof Theft) {
         return Failure::RefreshTokenReused;
      }
      // ?
      if ($Result === null) {
         return Failure::InvalidRefreshToken;
      }

      // :
      return new Rotation(user: $Result->user, refresh: $Result->value);
   }

   public function grant (Account $Account, #[SensitiveParameter] string $refresh): Grant
   {
      $now = time();
      $access = $this->JWT->sign([
         'iss' => $this->issuer,
         'sub' => $Account->id,
         'email' => $Account->email,
         'iat' => $now,
         'exp' => $now + $this->access,
      ]);

      // :
      return new Grant(access: $access, refresh: $refresh, expires: $this->access, user: $Account->id);
   }

   public function forget (#[SensitiveParameter] string $token): void
   {
      $this->Trust->forget($token);
   }

   public function revoke (string $user): void
   {
      $this->Trust->revoke($user);
   }
}
