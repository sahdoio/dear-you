<?php

use Bootgly\ACI\Tests\Suite\Test;
use DearYou\Modules\Shared\App\Http\Action;
use DearYou\Modules\Shared\Infra\Work;
use DearYou\tests\Unit\fixtures\ProbesController;


return new Test(
   description: 'Action validates at registration and builds a fresh, autowired controller per request',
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

      $Action = new Action(ProbesController::class, 'show');
      $request = new stdClass;
      $response = new stdClass;
      [$first, $passedRequest, $passedResponse] = $Action($request, $response);
      [$second] = $Action($request, $response);

      yield assert(
         assertion: $passedRequest === $request && $passedResponse === $response,
         description: 'request and response reach the action'
      );
      yield assert(
         assertion: $first->Work instanceof Work,
         description: 'constructor dependencies are autowired'
      );
      yield assert(
         assertion: $first !== $second,
         description: 'a fresh controller per request'
      );
   }
);
