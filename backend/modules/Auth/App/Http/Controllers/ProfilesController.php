<?php

namespace DearYou\Modules\Auth\App\Http\Controllers;


use Bootgly\API\Security\Identity;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Modules\Auth\App\Http\Failures;
use DearYou\Modules\Auth\App\Http\Resources\Users;
use DearYou\Modules\Auth\App\UseCases\ShowProfile;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Shared\App\Http\Controller;
use DearYou\Modules\Shared\Infra\Database;


class ProfilesController extends Controller
{
   /**
    * GET /v1/auth/me — the authenticated account (JWT guard upstream).
    */
   public function show (
      Request $request,
      Response $response,
      Database $database,
      ShowProfile $showProfile,
      Users $users
   ): Response
   {
      $identity = $request->identity;
      // ?
      if ($identity instanceof Identity === false) {
         throw Failures::translate(Failure::Unauthenticated);
      }
      $user = $identity->id;

      $result = $database->transact(static fn () => $showProfile->execute($user));
      // ?
      if ($result instanceof Failure) {
         throw Failures::translate($result);
      }

      // :
      return $response->code(200)->JSON->send([
         'user' => $users->transform($result),
      ]);
   }
}
