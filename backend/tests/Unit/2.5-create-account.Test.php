<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Auth\App\UseCases\CreateAccount;
use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\tests\Unit\fixtures\Accounts;


return new Test(
   description: 'CreateAccount enrolls a normalized account without a session and rejects duplicates',
   test: function () {
      $Accounts = new Accounts;
      $UseCase = new CreateAccount($Accounts);

      $Result = $UseCase->execute(' Dev ', ' DEV@DearYou.local ', 'secret-pass-1');
      yield assert(
         assertion: $Result instanceof Account && $Result->email === 'dev@dearyou.local' && $Result->name === 'Dev',
         description: 'account created (name trimmed, e-mail normalized)'
      );
      yield assert(
         assertion: $UseCase->execute('Dev', 'dev@dearyou.local', 'other-pass-1') === Failure::EmailTaken,
         description: 'second run ⇒ EmailTaken (idempotent seeding)'
      );
   }
);
