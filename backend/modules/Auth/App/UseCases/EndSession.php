<?php

namespace DearYou\Modules\Auth\App\UseCases;


use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Ports\Tokens;


/**
 * Close one device session (idempotent).
 */
final class EndSession
{
   // * Config
   private Tokens $Tokens;


   public function __construct (Tokens $Tokens)
   {
      // * Config
      $this->Tokens = $Tokens;
   }

   public function execute (#[SensitiveParameter] string $token): void
   {
      $this->Tokens->forget($token);
   }
}
