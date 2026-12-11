<?php

namespace DearYou\Controllers;


use function trim;

use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\ADI\Validators\Email;
use Bootgly\ADI\Validators\Regex;
use Bootgly\ADI\Validators\Required;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Auth\Accounts;
use DearYou\Resources\Users;


class Registrations extends Controller
{
   /**
    * POST /v1/auth/register — enroll an account and open its first session.
    */
   public function create (Request $Request, Response $Response): Response
   {
      $input = $this->parse($Request, ['name', 'email', 'password']);
      $input['name'] = trim($input['name']);
      $input['email'] = Accounts::normalize($input['email']);

      $this->validate($input, [
         'name' => [new Required, new Regex('/\A.{1,120}\z/su', 'name must have between 1 and 120 characters.')],
         'email' => [new Required, new Email, new Regex('/\A.{1,254}\z/su', 'email must have at most 254 characters.')],
         // ! Regex length gate — Minimum() reads numeric-only strings as numbers
         'password' => [new Required, new Regex('/\A.{8,1024}\z/su', 'password must have between 8 and 1024 characters.')],
      ]);

      // :
      return $Response->defer(function (Response $Response) use ($input): void {
         $result = $Response->Database->transact(function (Transaction $Transaction) use ($input): null|array {
            $Account = new Accounts($Transaction)->register($input['name'], $input['email'], $input['password']);
            // ?
            if ($Account === null) {
               return null;
            }

            return [$Account, $this->open($Transaction)->open($Account)];
         });
         // ? Duplicate e-mail
         if ($result === null) {
            throw self::fail(409, 'email_taken', 'This e-mail is already registered.');
         }

         [$Account, $Grant] = $result;

         $Response->code(201)->JSON->send([
            'user' => new Users()->transform($Account),
            'tokens' => $Grant->export(),
         ]);
      });
   }
}
