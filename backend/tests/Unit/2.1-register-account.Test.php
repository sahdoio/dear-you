<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Auth\App\UseCases\RegisterAccount;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Domain\Session;
use DearYou\tests\Unit\fixtures\Accounts;
use DearYou\tests\Unit\fixtures\Tokens;


return new Test(
   description: 'RegisterAccount enrolls a normalized account, opens a session and rejects duplicates',
   test: function () {
      $Accounts = new Accounts;
      $UseCase = new RegisterAccount($Accounts, new Tokens);

      $Result = $UseCase->execute('  Ana  ', ' ANA@DearYou.test ', 'secret-pass-1');
      yield assert(assertion: $Result instanceof Session, description: 'session opened');
      yield assert(assertion: $Accounts->enrolled[0] === ['Ana', 'ana@dearyou.test'], description: 'name trimmed, e-mail normalized');
      yield assert(assertion: $Result->Grant->refresh === 'refresh-1', description: 'refresh token issued for the new account');

      yield assert(
         assertion: $UseCase->execute('Other', 'ana@dearyou.test', 'secret-pass-2') === Failure::EmailTaken,
         description: 'duplicate e-mail ⇒ EmailTaken'
      );
   }
);
