<?php

namespace DearYou\Modules\Auth\Domain;


use SensitiveParameter;

use Bootgly\ABI\Debugging\Data\Vars\Redactable;
use Bootgly\ABI\Debugging\Data\Vars\Redactable\Secret;


/**
 * Token pair handed to a client after register, login or refresh.
 */
final class Grant
{
   use Redactable;

   // * Data
   #[Secret]
   public private(set) string $access;
   #[Secret]
   public private(set) string $refresh;
   /** Access token lifetime in seconds. */
   public private(set) int $expires;
   public private(set) string $user;


   public function __construct (
      #[SensitiveParameter] string $access,
      #[SensitiveParameter] string $refresh,
      int $expires,
      string $user
   )
   {
      // * Data
      $this->access = $access;
      $this->refresh = $refresh;
      $this->expires = $expires;
      $this->user = $user;
   }

   /**
    * Wire shape (OAuth 2.0 token response style).
    *
    * @return array{access_token:string, token_type:string, expires_in:int, refresh_token:string}
    */
   public function export (): array
   {
      // :
      return [
         'access_token' => $this->access,
         'token_type' => 'Bearer',
         'expires_in' => $this->expires,
         'refresh_token' => $this->refresh,
      ];
   }
}
