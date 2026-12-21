<?php

namespace DearYou\Modules\Auth\App\Http\Controllers;


use function preg_match;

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
use DearYou\Modules\Auth\Infra\Container;
use DearYou\Modules\Shared\App\Http\Controller;


class SessionsController extends Controller
{
   /** Refresh token wire shape: 16-hex selector + '.' + 64-hex validator. */
   private const string REFRESH = '/\A[0-9a-f]{16}\.[0-9a-f]{64}\z/';


   /**
    * POST /v1/auth/login — verify credentials and open a device session.
    */
   public function create (Request $Request, Response $Response): Response
   {
      $input = $this->parse($Request, ['email', 'password']);
      $input['email'] = Account::normalize($input['email']);

      $this->validate($input, [
         'email' => [new Required, new Email],
         'password' => [new Required, new Regex('/\A.{1,1024}\z/su', 'password must have at most 1024 characters.')],
      ]);

      // :
      return $Response->defer(function (Response $Response) use ($input): void {
         $Result = new Container($Response->Database)->run(
            AuthenticateAccount::class,
            static fn (AuthenticateAccount $UseCase) => $UseCase->execute($input['email'], $input['password'])
         );
         // ?
         if ($Result instanceof Failure) {
            throw Failures::translate($Result);
         }

         $Response->code(200)->JSON->send([
            'user' => new Users()->transform($Result->Account),
            'tokens' => $Result->Grant->export(),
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
         throw Failures::translate(Failure::InvalidRefreshToken);
      }

      // :
      return $Response->defer(function (Response $Response) use ($input): void {
         // ! The failure is reported only after the unit of work committed —
         //   a reuse (RefreshTokenReused) revocation MUST persist.
         $Result = new Container($Response->Database)->run(
            RefreshSession::class,
            static fn (RefreshSession $UseCase) => $UseCase->execute($input['refresh_token'])
         );
         // ?
         if ($Result instanceof Failure) {
            throw Failures::translate($Result);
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
         new Container($Response->Database)->run(
            EndSession::class,
            static fn (EndSession $UseCase) => $UseCase->execute($input['refresh_token'])
         );

         $Response(code: 204);
      });
   }
}
