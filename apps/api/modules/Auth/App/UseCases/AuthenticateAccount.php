<?php

namespace DearYou\Modules\Auth\App\UseCases;


use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Ports\Accounts;
use DearYou\Modules\Auth\Domain\Ports\Tokens;
use DearYou\Modules\Auth\Domain\Session;


/**
 * Verify credentials and open a new device session.
 */
final class AuthenticateAccount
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

   public function execute (string $email, #[SensitiveParameter] string $password): Session|Failure
   {
      $Account = $this->Accounts->verify(Account::normalize($email), $password);
      // ? Uniform failure — never reveals which half was wrong
      if ($Account === null) {
         return Failure::InvalidCredentials;
      }

      // :
      return new Session($Account, $this->Tokens->issue($Account));
   }
}
