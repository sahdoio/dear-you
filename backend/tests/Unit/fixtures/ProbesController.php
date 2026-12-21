<?php

namespace DearYou\tests\Unit\fixtures;


use stdClass;

use DearYou\Modules\Auth\App\UseCases\CreateAccount;
use DearYou\Modules\Shared\Infra\Database;


/**
 * Controller probe: returns what the container injected.
 */
final class ProbesController
{
   /**
    * @return array{controller:self,Database:Database,CreateAccount:CreateAccount,Entry:stdClass}
    */
   public function show (Database $Database, CreateAccount $CreateAccount, stdClass $Entry): array
   {
      // :
      return [
         'controller' => $this,
         'Database' => $Database,
         'CreateAccount' => $CreateAccount,
         'Entry' => $Entry,
      ];
   }
}
