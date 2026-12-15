<?php

namespace Tests\Unit;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class ExpiredLoginSessionTest extends TestCase
{
    public function test_expired_login_session_redirects_to_a_fresh_login_page(): void
    {
        $request = Request::create('/login', 'POST');
        $request->setLaravelSession($this->app['session']->driver());
        $response = $this->app->make(ExceptionHandler::class)->render(
            $request,
            new TokenMismatchException,
        );

        $this->assertSame(route('login'), $response->headers->get('Location'));
        $this->assertSame('Your login session expired. Please sign in again.', $request->session()->get('status'));
    }
}
