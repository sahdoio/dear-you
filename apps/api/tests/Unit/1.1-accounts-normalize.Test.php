<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Auth\Accounts;


return new Test(
   description: 'Accounts::normalize trims and lowercases e-mails (multibyte-safe)',
   test: function () {
      yield assert(
         assertion: Accounts::normalize('  Ana.Souza@DearYou.TEST ') === 'ana.souza@dearyou.test',
         description: 'trim + lowercase'
      );
      yield assert(
         assertion: Accounts::normalize('ÉLODIE@exemplo.com') === 'élodie@exemplo.com',
         description: 'multibyte lowercase'
      );
   }
);
