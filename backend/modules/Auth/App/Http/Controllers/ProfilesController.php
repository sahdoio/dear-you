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
use DearYou\Modules\Shared\Infra\Work;


class ProfilesController extends Controller
{
   // * Config
   private Work $Work;
   private Users $Users;


   public function __construct (Work $Work, Users $Users)
   {
      // * Config
      $this->Work = $Work;
      $this->Users = $Users;
   }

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
         $result = $this->Work->run(
            $response->Database,
            ShowProfile::class,
            static fn (ShowProfile $useCase) => $useCase->execute($user)
         );
         // ?
         if ($result instanceof Failure) {
            throw Failures::translate($result);
         }

         $response->code(200)->JSON->send([
            'user' => $this->Users->transform($result),
         ]);
      });
   }
}
