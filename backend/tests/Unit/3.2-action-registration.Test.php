<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Shared\App\Http\Action;
use DearYou\tests\Unit\fixtures\ProbesController;


return new Test(
   description: 'Action rejects a nonexistent controller method at registration (E2E covers dispatch)',
   test: function () {
      try {
         new Action(ProbesController::class, 'missing');
         $rejected = false;
      }
      catch (InvalidArgumentException) {
         $rejected = true;
      }
      yield assert(
         assertion: $rejected,
         description: 'a nonexistent action fails at registration'
      );
   }
);
