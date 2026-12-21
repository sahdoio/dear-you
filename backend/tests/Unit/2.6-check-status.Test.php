<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Status\App\UseCases\CheckStatus;
use DearYou\tests\Unit\fixtures\Clock;


return new Test(
   description: 'CheckStatus answers the database time',
   test: function () {
      yield assert(
         assertion: new CheckStatus(new Clock)->execute() === '2026-01-02T03:04:05Z',
         description: 'time read through the port'
      );
   }
);
