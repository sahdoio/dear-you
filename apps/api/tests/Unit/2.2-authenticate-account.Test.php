<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Auth\App\UseCases\AuthenticateAccount;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Session;
use DearYou\tests\Unit\fixtures\Accounts;
use DearYou\tests\Unit\fixtures\Tokens;


return new Test(
   description: 'AuthenticateAccount opens a session on valid credentials and fails uniformly otherwise',
   test: function () {
      $Accounts = new Accounts;
      $Accounts->enroll('Ana', 'ana@dearyou.test', 'secret-pass-1');
      $UseCase = new AuthenticateAccount($Accounts, new Tokens);

      yield assert(
         assertion: $UseCase->execute(' Ana@DearYou.test', 'secret-pass-1') instanceof Session,
         description: 'valid credentials (e-mail normalized) ⇒ session'
      );
      yield assert(
         assertion: $UseCase->execute('ana@dearyou.test', 'wrong-pass') === Failure::InvalidCredentials,
         description: 'wrong password ⇒ InvalidCredentials'
      );
      yield assert(
         assertion: $UseCase->execute('nobody@dearyou.test', 'secret-pass-1') === Failure::InvalidCredentials,
         description: 'unknown e-mail ⇒ the same InvalidCredentials'
      );
   }
);
