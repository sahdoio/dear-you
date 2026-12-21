<?php

namespace DearYou\Modules\Auth\App\Http\Controllers;


use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\API\Security\Identity;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Modules\Auth\App\Http\Failures;
use DearYou\Modules\Auth\App\Http\Resources\Users;
use DearYou\Modules\Auth\App\UseCases\ShowProfile;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Infra\Persistence\Accounts;
use DearYou\Modules\Shared\App\Http\Controller;


class ProfilesController extends Controller
{
   /**
    * GET /v1/auth/me — the authenticated account (JWT guard upstream).
    */
   public function show (Request $request, Response $response): Response
   {
      $identity = $request->identity;
      // ?
      if ($identity instanceof Identity === false) {
         throw Failures::translate(Failure::Unauthenticated);
      }
      $user = $identity->id;

      // :
      return $response->defer(function (Response $response) use ($user): void {
         $result = $response->Database->transact(
            static fn (Transaction $transaction) => new ShowProfile(
               new Accounts($transaction)
            )->execute($user)
         );
         // ?
         if ($result instanceof Failure) {
            throw Failures::translate($result);
         }

         $response->code(200)->JSON->send([
            'user' => new Users()->transform($result),
         ]);
      });
   }
}
