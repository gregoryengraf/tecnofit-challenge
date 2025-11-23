<?php

declare(strict_types=1);
/**
 * This file is part of Hyperf.
 *
 * @link     https://www.hyperf.io
 * @document https://hyperf.wiki
 * @contact  group@hyperf.io
 * @license  https://github.com/hyperf/hyperf/blob/master/LICENSE
 */

use Hyperf\HttpServer\Router\Router;

Router::addRoute(['GET', 'POST', 'HEAD'], '/', 'App\Controller\IndexController@index');

Router::get('/favicon.ico', function () {
    return '';
});

Router::post('/account/{accountId}/balance/withdraw', 'App\Controller\WithdrawController@withdraw', [
    'middleware' => [App\Middleware\IdempotencyMiddleware::class],
]);

Router::post('/account/{accountId}/pix-key', 'App\Controller\AccountController@registerPixKey');
