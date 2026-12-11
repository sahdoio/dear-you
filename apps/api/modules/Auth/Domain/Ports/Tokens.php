<?php

namespace DearYou\Modules\Auth\Domain\Ports;


use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Grant;
use DearYou\Modules\Auth\Domain\Rotation;


/**
 * Session token store — short-lived access tokens and rotating refresh tokens.
 */
interface Tokens
{
   /**
    * Open a new device session (new refresh token + access token).
    */
   public function issue (Account $Account): Grant;

   /**
    * Rotate a refresh token.
    *
    * @return Rotation|Failure `InvalidRefreshToken` for unknown, expired or
    *    malformed tokens (and benign retries inside the grace window);
    *    `RefreshTokenReused` when reuse was detected and every session of the
    *    owner was revoked.
    */
   public function rotate (#[SensitiveParameter] string $token): Rotation|Failure;

   /**
    * Sign a fresh access token for an already rotated refresh token.
    */
   public function grant (Account $Account, #[SensitiveParameter] string $refresh): Grant;

   /**
    * Close one device session (idempotent).
    */
   public function forget (#[SensitiveParameter] string $token): void;

   /**
    * Close every device session of a user.
    */
   public function revoke (string $user): void;
}
