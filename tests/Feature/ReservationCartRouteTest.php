<?php

namespace Tests\Feature;

use App\Http\Controllers\ReservationCartController;
use Illuminate\Http\Request;
use Tests\TestCase;

class ReservationCartRouteTest extends TestCase
{
    public function test_checkout_fixed_route_is_not_captured_by_dynamic_book_route(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/gio-dat-muon/gui-yeu-cau', 'POST')
        );

        $this->assertSame(
            ReservationCartController::class . '@checkout',
            $route->getActionName()
        );
        $this->assertSame('reservation-cart.checkout', $route->getName());
    }
}
