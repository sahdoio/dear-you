<?php

namespace DearYou\Controllers;


use function preg_match;

use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\ADI\Validators\Email;
use Bootgly\ADI\Validators\Regex;
use Bootgly\ADI\Validators\Required;
use Bootgly\API\Security\Tokens\Theft;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Auth\Accounts;
use DearYou\Resources\Users;


class Sessions extends Controller
{
   /** Refresh token wire shape: 16-hex selector + '.' + 64-hex validator. */
   private const string REFRESH = '/\A[0-9a-f]{16}\.[0-9a-f]{64}\z/';


   /**
    * POST /v1/auth/login — verify credentials and open a device session.
    */
   public function create (Request $Request, Response $Response): Response
   {
      $input = $this->parse($Request, ['email', 'password']);
      $input['email'] = Accounts::normalize($input['email']);

      $this->validate($input, [
         'email' => [new Required, new Email],
         'password' => [new Required, new Regex('/\A.{1,1024}\z/su', 'password must have at most 1024 characters.')],
      ]);

      // :
      return $Response->defer(function (Response $Response) use ($input): void {
         $result = $Response->Database->transact(function (Transaction $Transaction) use ($input): null|array {
            $Account = new Accounts($Transaction)->authenticate($input['email'], $input['password']);
            // ?
            if ($Account === null) {
               return null;
            }

            return [$Account, $this->open($Transaction)->open($Account)];
         });
         // ? Uniform failure — never reveals which half was wrong
         if ($result === null) {
            throw self::fail(401, 'invalid_credentials', 'Invalid e-mail or password.');
         }

         [$Account, $Grant] = $result;

         $Response->code(200)->JSON->send([
            'user' => new Users()->transform($Account),
            'tokens' => $Grant->export(),
         ]);
      });
   }

   /**
    * POST /v1/auth/refresh — rotate the refresh token.
    */
   public function update (Request $Request, Response $Response): Response
   {
      $input = $this->parse($Request, ['refresh_token']);

      $this->validate($input, [
         'refresh_token' => [new Required],
      ]);
      // ? Malformed — no database round-trip
      if (preg_match(self::REFRESH, $input['refresh_token']) !== 1) {
         throw self::fail(401, 'invalid_refresh_token', 'The refresh token is invalid or expired.');
      }

      // :
      return $Response->defer(function (Response $Response) use ($input): void {
         // ! The revocation of a reuse (Theft) MUST commit — so the problem is
         //   thrown only after the unit of work has settled.
         $Result = $Response->Database->transact(function (Transaction $Transaction) use ($input): mixed {
            $Accounts = new Accounts($Transaction);

            return $this->open($Transaction)->renew(
               $input['refresh_token'],
               static fn (string $user): null|string => $Accounts->find($user)?->email
            );
         });
         // ?
         if ($Result instanceof Theft) {
            throw self::fail(401, 'refresh_token_reused', 'Refresh token reuse detected: every session of this account was revoked.');
         }
         // ?
         if ($Result === null) {
            throw self::fail(401, 'invalid_refresh_token', 'The refresh token is invalid or expired.');
         }

         $Response->code(200)->JSON->send([
            'tokens' => $Result->export(),
         ]);
      });
   }

   /**
    * POST /v1/auth/logout — close this device session (idempotent).
    */
   public function delete (Request $Request, Response $Response): Response
   {
      $input = $this->parse($Request, ['refresh_token']);

      $this->validate($input, [
         'refresh_token' => [new Required],
      ]);
      // ?: Malformed — nothing to close
      if (preg_match(self::REFRESH, $input['refresh_token']) !== 1) {
         return $Response(code: 204);
      }

      // :
      return $Response->defer(function (Response $Response) use ($input): void {
         $Response->Database->transact(function (Transaction $Transaction) use ($input): void {
            $this->open($Transaction)->close($input['refresh_token']);
         });

         $Response(code: 204);
      });
   }
}
