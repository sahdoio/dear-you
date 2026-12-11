<?php

namespace DearYou\Modules\Auth\Domain\Ports;


use SensitiveParameter;

use DearYou\Modules\Auth\Domain\Account;


/**
 * Account repository — credentials and profile storage.
 */
interface Accounts
{
   /**
    * Enroll a new account (e-mail already normalized).
    *
    * @return null|Account `null` when the e-mail is already registered.
    */
   public function enroll (string $name, string $email, #[SensitiveParameter] string $password): null|Account;

   /**
    * Verify credentials with a uniform answer for unknown e-mail and wrong password.
    */
   public function verify (string $email, #[SensitiveParameter] string $password): null|Account;

   /**
    * Look up an account by id.
    */
   public function find (string $id): null|Account;
}
