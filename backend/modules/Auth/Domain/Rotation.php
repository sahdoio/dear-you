<?php

namespace DearYou\Modules\Auth\Domain;


use SensitiveParameter;

use Bootgly\ABI\Debugging\Data\Vars\Redactable;
use Bootgly\ABI\Debugging\Data\Vars\Redactable\Secret;


/**
 * Outcome of a successful refresh token rotation: the owner and the new refresh token.
 */
final class Rotation
{
   use Redactable;

   // * Data
   public private(set) string $user;
   #[Secret]
   public private(set) string $refresh;


   public function __construct (string $user, #[SensitiveParameter] string $refresh)
   {
      // * Data
      $this->user = $user;
      $this->refresh = $refresh;
   }
}
