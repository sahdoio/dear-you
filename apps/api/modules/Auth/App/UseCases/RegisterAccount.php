<?php

namespace DearYou\Modules\Auth\App\UseCases;


use function trim;
use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Ports\Accounts;
use DearYou\Modules\Auth\Domain\Ports\Tokens;
use DearYou\Modules\Auth\Domain\Session;


/**
 * Enroll a new account and open its first device session.
 */
final class RegisterAccount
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

   public function execute (string $name, string $email, #[SensitiveParameter] string $password): Session|Failure
   {
      // @ The unique e-mail index is the only duplicate gate (no check-then-insert race)
      $Account = $this->Accounts->enroll(trim($name), Account::normalize($email), $password);
      // ?
      if ($Account === null) {
         return Failure::EmailTaken;
      }

      // :
      return new Session($Account, $this->Tokens->issue($Account));
   }
}
