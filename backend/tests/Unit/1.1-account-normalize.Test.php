<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Auth\Domain\Account;


return new Test(
   description: 'Account::normalize trims and lowercases e-mails (multibyte-safe)',
   test: function () {
      yield assert(
         assertion: Account::normalize('  Ana.Souza@DearYou.TEST ') === 'ana.souza@dearyou.test',
         description: 'trim + lowercase'
      );
      yield assert(
         assertion: Account::normalize('ÉLODIE@exemplo.com') === 'élodie@exemplo.com',
         description: 'multibyte lowercase'
      );
   }
);
