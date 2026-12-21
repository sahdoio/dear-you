<?php

namespace DearYou\Modules\Auth\App\Http\Controllers;


use function preg_match;

use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\ADI\Validators\Email;
use Bootgly\ADI\Validators\Regex;
use Bootgly\ADI\Validators\Required;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Modules\Auth\App\Http\Failures;
use DearYou\Modules\Auth\App\Http\Resources\Users;
use DearYou\Modules\Auth\App\UseCases\AuthenticateAccount;
use DearYou\Modules\Auth\App\UseCases\EndSession;
use DearYou\Modules\Auth\App\UseCases\RefreshSession;
use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Infra\Persistence\Accounts;
use DearYou\Modules\Auth\Infra\Security\Tokens;
use DearYou\Modules\Shared\App\Http\Controller;


class SessionsController extends Controller
{
   /** Refresh token wire shape: 16-hex selector + '.' + 64-hex validator. */
   private const string REFRESH = '/\A[0-9a-f]{16}\.[0-9a-f]{64}\z/';


   /**
    * POST /v1/auth/login — verify credentials and open a device session.
    */
   public function create (Request $request, Response $response): Response
   {
      $input = $this->parse($request, ['email', 'password']);
      $input['email'] = Account::normalize($input['email']);

      $this->validate($input, [
         'email' => [new Required, new Email],
         'password' => [new Required, new Regex('/\A.{1,1024}\z/su', 'password must have at most 1024 characters.')],
      ]);

      // :
      return $response->defer(function (Response $response) use ($input): void {
         $result = $response->Database->transact(
            static fn (Transaction $transaction) => new AuthenticateAccount(
               new Accounts($transaction),
               Tokens::load($transaction)
            )->execute($input['email'], $input['password'])
         );
         // ?
         if ($result instanceof Failure) {
            throw Failures::translate($result);
         }

         $response->code(200)->JSON->send([
            'user' => new Users()->transform($result->Account),
            'tokens' => $result->Grant->export(),
         ]);
      });
   }

   /**
    * POST /v1/auth/refresh — rotate the refresh token.
    */
   public function update (Request $request, Response $response): Response
   {
      $input = $this->parse($request, ['refresh_token']);

      $this->validate($input, [
         'refresh_token' => [new Required],
      ]);
      // ? Malformed — no database round-trip
      if (preg_match(self::REFRESH, $input['refresh_token']) !== 1) {
         throw Failures::translate(Failure::InvalidRefreshToken);
      }

      // :
      return $response->defer(function (Response $response) use ($input): void {
         // ! The failure is reported only after the unit of work committed —
         //   a reuse (RefreshTokenReused) revocation MUST persist.
         $result = $response->Database->transact(
            static fn (Transaction $transaction) => new RefreshSession(
               new Accounts($transaction),
               Tokens::load($transaction)
            )->execute($input['refresh_token'])
         );
         // ?
         if ($result instanceof Failure) {
            throw Failures::translate($result);
         }

         $response->code(200)->JSON->send([
            'tokens' => $result->export(),
         ]);
      });
   }

   /**
    * POST /v1/auth/logout — close this device session (idempotent).
    */
   public function delete (Request $request, Response $response): Response
   {
      $input = $this->parse($request, ['refresh_token']);

      $this->validate($input, [
         'refresh_token' => [new Required],
      ]);
      // ?: Malformed — nothing to close
      if (preg_match(self::REFRESH, $input['refresh_token']) !== 1) {
         return $response(code: 204);
      }

      // :
      return $response->defer(function (Response $response) use ($input): void {
         $response->Database->transact(
            static fn (Transaction $transaction) => new EndSession(
               Tokens::load($transaction)
            )->execute($input['refresh_token'])
         );

         $response(code: 204);
      });
   }
}
