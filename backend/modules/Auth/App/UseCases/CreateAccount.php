<?php

namespace DearYou\Modules\Auth\App\UseCases;


use function trim;
use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Ports\Accounts;


/**
 * Enroll an account without opening a session (seeders, admin tooling).
 */
final class CreateAccount
{
   // * Config
   private Accounts $Accounts;


   public function __construct (Accounts $Accounts)
   {
      // * Config
      $this->Accounts = $Accounts;
   }

   public function execute (string $name, string $email, #[SensitiveParameter] string $password): Account|Failure
   {
      // :
      return $this->Accounts->enroll(trim($name), Account::normalize($email), $password)
         ?? Failure::EmailTaken;
   }
}
