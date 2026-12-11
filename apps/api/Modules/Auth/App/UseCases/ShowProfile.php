<?php

namespace DearYou\Modules\Auth\App\UseCases;


use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Ports\Accounts;


/**
 * Read the profile of the authenticated user.
 */
final class ShowProfile
{
   // * Config
   private Accounts $Accounts;


   public function __construct (Accounts $Accounts)
   {
      // * Config
      $this->Accounts = $Accounts;
   }

   public function execute (string $user): Account|Failure
   {
      // ? A valid token may outlive its account
      // :
      return $this->Accounts->find($user) ?? Failure::Unauthenticated;
   }
}
