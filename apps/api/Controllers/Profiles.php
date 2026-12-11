<?php

namespace DearYou\Controllers;


use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\API\Security\Identity;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Auth\Accounts;
use DearYou\Resources\Users;


class Profiles extends Controller
{
   /**
    * GET /v1/auth/me — the authenticated account (JWT guard upstream).
    */
   public function show (Request $Request, Response $Response): Response
   {
      $Identity = $Request->identity;
      // ?
      if ($Identity instanceof Identity === false) {
         throw self::fail(401, 'unauthenticated', 'A valid access token is required.');
      }
      $user = $Identity->id;

      // :
      return $Response->defer(function (Response $Response) use ($user): void {
         $Account = $Response->Database->transact(
            static fn (Transaction $Transaction) => new Accounts($Transaction)->find($user)
         );
         // ? Token outlived its account
         if ($Account === null) {
            throw self::fail(401, 'unauthenticated', 'A valid access token is required.');
         }

         $Response->code(200)->JSON->send([
            'user' => new Users()->transform($Account),
         ]);
      });
   }
}
