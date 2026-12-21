<?php

namespace DearYou\Modules\Status\App\Http\Controllers;


use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Modules\Shared\App\Http\Controller;
use DearYou\Modules\Shared\Infra\Database;
use DearYou\Modules\Status\App\UseCases\CheckStatus;


class StatusController extends Controller
{
   /**
    * GET /v1/status — the API answers and reaches its database.
    */
   public function show (Response $response, Database $database, CheckStatus $checkStatus): Response
   {
      $time = $database->transact(static fn () => $checkStatus->execute());

      // :
      return $response->code(200)->JSON->send([
         'status' => 'ok',
         'database' => ['time' => $time],
      ]);
   }
}
