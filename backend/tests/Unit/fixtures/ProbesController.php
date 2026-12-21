<?php

namespace DearYou\tests\Unit\fixtures;


use DearYou\Modules\Shared\Infra\Work;


/**
 * Controller probe: echoes the injected collaborator and its own identity.
 */
final class ProbesController
{
   // * Config
   public Work $Work;


   public function __construct (Work $Work)
   {
      // * Config
      $this->Work = $Work;
   }

   /**
    * @return array{0:self,1:object,2:object}
    */
   public function show (object $request, object $response): array
   {
      // :
      return [$this, $request, $response];
   }
}
