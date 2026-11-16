<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;

class OrderPrintController extends Controller
{
    public function __invoke(Order $order): View
    {
        return view('admin.order-ticket', ['order' => $order->load('items')]);
    }
}
