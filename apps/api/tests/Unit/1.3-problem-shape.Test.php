<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Shared\App\Http\Controller;


return new Test(
   description: 'Controller::fail builds RFC 9457 problems with a stable code',
   test: function () {
      $Problem = Controller::fail(409, 'email_taken', 'This e-mail is already registered.');

      yield assert(assertion: $Problem->status === 409, description: 'status');
      yield assert(assertion: $Problem->title === 'Conflict', description: 'title from the HTTP status text');
      yield assert(assertion: $Problem->type === 'https://dear-you.app/problems/email_taken', description: 'type URI');
      yield assert(assertion: $Problem->extensions === ['code' => 'email_taken'], description: 'code extension');
   }
);
