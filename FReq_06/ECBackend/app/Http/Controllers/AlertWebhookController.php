<?php

namespace App\Http\Controllers;

use App\Http\Requests\AlertWebhookRequest;
use App\Services\Alerts\AlertService;
use App\Traits\ApiResponse;

class AlertWebhookController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly AlertService $alerts) {}

    public function receive(AlertWebhookRequest $request)
    {
        $received = $this->alerts->receive($request->input('alerts'));

        return $this->success(['received' => $received], 'Alerts received', 202);
    }
}
