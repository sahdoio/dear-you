<?php

namespace DearYou\Modules\Auth\App\Http\Controllers;


use function trim;

use Bootgly\ADI\Databases\SQL\Transaction;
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
use DearYou\Modules\Auth\Infra\Persistence\Accounts;
use DearYou\Modules\Auth\Infra\Security\Tokens;
use DearYou\Modules\Shared\App\Http\Controller;


class RegistrationsController extends Controller
{
   /**
    * POST /v1/auth/register — enroll an account and open its first session.
    */
   public function create (Request $request, Response $response): Response
   {
      $input = $this->parse($request, ['name', 'email', 'password']);
      $input['name'] = trim($input['name']);
      $input['email'] = Account::normalize($input['email']);

      $this->validate($input, [
         'name' => [new Required, new Regex('/\A.{1,120}\z/su', 'name must have between 1 and 120 characters.')],
         'email' => [new Required, new Email, new Regex('/\A.{1,254}\z/su', 'email must have at most 254 characters.')],
         // ! Regex length gate — Minimum() reads numeric-only strings as numbers
         'password' => [new Required, new Regex('/\A.{8,1024}\z/su', 'password must have between 8 and 1024 characters.')],
      ]);

      // :
      return $response->defer(function (Response $response) use ($input): void {
         $result = $response->Database->transact(
            static fn (Transaction $transaction) => new RegisterAccount(
               new Accounts($transaction),
               Tokens::load($transaction)
            )->execute($input['name'], $input['email'], $input['password'])
         );
         // ?
         if ($result instanceof Failure) {
            throw Failures::translate($result);
         }

         $response->code(201)->JSON->send([
            'user' => new Users()->transform($result->Account),
            'tokens' => $result->Grant->export(),
         ]);
      });
   }
}
