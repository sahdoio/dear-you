<?php

namespace DearYou\Modules\Auth\App\Http\Controllers;


use function trim;

use Bootgly\ADI\Validators\Email;
use Bootgly\ADI\Validators\Regex;
use Bootgly\ADI\Validators\Required;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Modules\Auth\App\Http\Failures;
use DearYou\Modules\Auth\App\Http\Resources\Users;
use DearYou\Modules\Auth\App\UseCases\RegisterAccount;
use DearYou\Modules\Auth\Domain\Account;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Infra\Container;
use DearYou\Modules\Shared\App\Http\Controller;


class RegistrationsController extends Controller
{
   /**
    * POST /v1/auth/register — enroll an account and open its first session.
    */
   public function create (Request $Request, Response $Response): Response
   {
      $input = $this->parse($Request, ['name', 'email', 'password']);
      $input['name'] = trim($input['name']);
      $input['email'] = Account::normalize($input['email']);

      $this->validate($input, [
         'name' => [new Required, new Regex('/\A.{1,120}\z/su', 'name must have between 1 and 120 characters.')],
         'email' => [new Required, new Email, new Regex('/\A.{1,254}\z/su', 'email must have at most 254 characters.')],
         // ! Regex length gate — Minimum() reads numeric-only strings as numbers
         'password' => [new Required, new Regex('/\A.{8,1024}\z/su', 'password must have between 8 and 1024 characters.')],
      ]);

      // :
      return $Response->defer(function (Response $Response) use ($input): void {
         $Result = new Container($Response->Database)->run(
            RegisterAccount::class,
            static fn (RegisterAccount $UseCase) => $UseCase->execute($input['name'], $input['email'], $input['password'])
         );
         // ?
         if ($Result instanceof Failure) {
            throw Failures::translate($Result);
         }

         $Response->code(201)->JSON->send([
            'user' => new Users()->transform($Result->Account),
            'tokens' => $Result->Grant->export(),
         ]);
      });
   }
}
