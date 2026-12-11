<?php

namespace DearYou\Modules\Auth\App\UseCases;


use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Grant;
use DearYou\Modules\Auth\Domain\Ports\Accounts;
use DearYou\Modules\Auth\Domain\Ports\Tokens;


/**
 * Rotate a refresh token and sign a fresh access token.
 */
final class RefreshSession
{
   // * Config
   private Accounts $Accounts;
   private Tokens $Tokens;


   public function __construct (Accounts $Accounts, Tokens $Tokens)
   {
      // * Config
      $this->Accounts = $Accounts;
      $this->Tokens = $Tokens;
   }

   public function execute (#[SensitiveParameter] string $token): Grant|Failure
   {
      $Rotation = $this->Tokens->rotate($token);
      // ? Invalid, or reused (every session already revoked)
      if ($Rotation instanceof Failure) {
         return $Rotation;
      }

      $Account = $this->Accounts->find($Rotation->user);
      // ? Account vanished between issue and rotation
      if ($Account === null) {
         $this->Tokens->revoke($Rotation->user);

         return Failure::InvalidRefreshToken;
      }

      // :
      return $this->Tokens->grant($Account, $Rotation->refresh);
   }
}
