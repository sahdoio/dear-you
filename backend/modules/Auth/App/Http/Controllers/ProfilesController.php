<?php

namespace DearYou\Modules\Auth\App\Http\Controllers;


use Bootgly\API\Security\Identity;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Modules\Auth\App\Http\Failures;
use DearYou\Modules\Auth\App\Http\Resources\Users;
use DearYou\Modules\Auth\App\UseCases\ShowProfile;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Infra\Container;
use DearYou\Modules\Shared\App\Http\Controller;


class ProfilesController extends Controller
{
   /**
    * GET /v1/auth/me — the authenticated account (JWT guard upstream).
    */
   public function show (Request $Request, Response $Response): Response
   {
      $Identity = $Request->identity;
      // ?
      if ($Identity instanceof Identity === false) {
         throw Failures::translate(Failure::Unauthenticated);
      }
      $user = $Identity->id;

      // :
      return $Response->defer(function (Response $Response) use ($user): void {
         $Result = new Container($Response->Database)->run(
            ShowProfile::class,
            static fn (ShowProfile $UseCase) => $UseCase->execute($user)
         );
         // ?
         if ($Result instanceof Failure) {
            throw Failures::translate($Result);
         }

         $Response->code(200)->JSON->send([
            'user' => new Users()->transform($Result),
         ]);
      });
   }
}
