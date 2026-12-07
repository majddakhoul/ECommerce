<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Http\Requests\ListAlertsRequest;
use App\Services\Alerts\AlertService;
use App\Support\AccessControl;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly AlertService $alerts) {}

    public function index(ListAlertsRequest $request)
    {
        $this->ensureAdmin($request);

        return $this->success([
            'firing' => $this->alerts->firing(),
            'recent' => $this->alerts->recent($request->validated('status'), (int) $request->validated('limit', 50)),
        ]);
    }

    public function clear(Request $request)
    {
        $this->ensureAdmin($request);

        $this->alerts->clear();

        return $this->success(null, 'Alerts cleared');
    }

    private function ensureAdmin(Request $request): void
    {
        if (!$request->user()->hasRole(AccessControl::ADMIN_ROLE)) {
            throw ApiException::forbidden('Only administrators can read the alerts.');
        }
    }
}
