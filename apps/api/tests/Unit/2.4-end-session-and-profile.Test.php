<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Auth\App\UseCases\EndSession;
use DearYou\Modules\Auth\App\UseCases\ShowProfile;
use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\tests\Unit\fixtures\Accounts;
use DearYou\tests\Unit\fixtures\Tokens;


return new Test(
   description: 'EndSession forgets the refresh token; ShowProfile reads the account or fails',
   test: function () {
      $Tokens = new Tokens;
      new EndSession($Tokens)->execute('token');
      yield assert(assertion: $Tokens->forgotten === ['token'], description: 'refresh token forgotten');

      $Accounts = new Accounts;
      $Accounts->enroll('Ana', 'ana@dearyou.test', 'secret-pass-1');
      $UseCase = new ShowProfile($Accounts);

      $Result = $UseCase->execute('1');
      yield assert(assertion: $Result instanceof Account && $Result->name === 'Ana', description: 'profile found');
      yield assert(assertion: $UseCase->execute('42') === Failure::Unauthenticated, description: 'missing account ⇒ Unauthenticated');
   }
);
