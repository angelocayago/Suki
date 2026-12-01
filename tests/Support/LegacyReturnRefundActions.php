<?php

namespace Tests\Support;

use App\Models\ReturnRefundRequest;
use App\Services\{ReturnRefundService, ReturnRefundWorkflowService};
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Testing\TestResponse;

/**
 * The Admin return/refund write routes and the legacy Seller recommendation route
 * were removed: Seller review is the only active decision path. Historical
 * ADMIN_REVIEW / FINANCIAL service methods are kept, so their tests call the
 * services here with the removed controllers' validation and role checks. The
 * result is rendered by the real exception handler, so HTTP-style assertions
 * (assertOk, assertForbidden, assertUnprocessable, assertJsonPath) still apply.
 */
trait LegacyReturnRefundActions
{
    protected function legacyAdminDecide(ReturnRefundRequest $request, array $data): TestResponse
    {
        return $this->legacyAction(function () use ($request, $data) {
            $request = ReturnRefundRequest::findOrFail($request->getKey()); // like route model binding
            $d = Validator::make($data, ['decision'=>'required|in:APPROVED,REJECTED','reason'=>'required|string|max:5000'])->validate();
            abort_unless(auth()->user()?->isAdmin(), 403);
            if ($d['decision'] === 'APPROVED' && config('returns.backend_enabled', false) === true) app(ReturnRefundWorkflowService::class)->assertApprovable($request, true);
            return app(ReturnRefundService::class)->decide($request, auth()->user(), $d['decision'], $d['reason']);
        });
    }

    protected function legacyAdminReview(ReturnRefundRequest $request, array $data): TestResponse
    {
        return $this->legacyAction(function () use ($request, $data) {
            $request = ReturnRefundRequest::findOrFail($request->getKey()); // like route model binding
            $d = Validator::make($data, ['action'=>'required|in:EVIDENCE_REQUESTED,ESCALATED','reason'=>'required|string|max:5000'])->validate();
            abort_unless(auth()->user()?->isAdmin(), 403);
            $service = app(ReturnRefundService::class);
            return $d['action'] === 'EVIDENCE_REQUESTED' ? $service->requestMoreEvidence($request, auth()->user(), $d['reason']) : $service->escalate($request, auth()->user(), $d['reason']);
        });
    }

    protected function legacyAdminAuthorizeReturn(ReturnRefundRequest $request, array $data): TestResponse
    {
        return $this->legacyAction(function () use ($request, $data) {
            $request = ReturnRefundRequest::findOrFail($request->getKey()); // like route model binding
            $d = Validator::make($data, ['reason'=>'required|string|max:5000'])->validate();
            abort_unless(auth()->user()?->isAdmin(), 403);
            return app(ReturnRefundService::class)->authorizePhysicalReturn($request, auth()->user(), $d['reason']);
        });
    }

    protected function legacySellerRespond(ReturnRefundRequest $request, array $data): TestResponse
    {
        return $this->legacyAction(function () use ($request, $data) {
            $request = ReturnRefundRequest::findOrFail($request->getKey()); // like route model binding
            $d = Validator::make($data, ['recommendation'=>'required|in:APPROVE,REJECT','note'=>'required|string|max:5000'])->validate();
            abort_unless(auth()->user()?->isSeller(), 403);
            return app(ReturnRefundService::class)->sellerRespond($request, auth()->user(), $d);
        });
    }

    private function legacyAction(callable $action): TestResponse
    {
        try {
            $response = response()->json($action());
        } catch (\Throwable $e) {
            $request = Request::create('/', 'PATCH', [], [], [], ['HTTP_ACCEPT'=>'application/json']);
            $response = $this->app->make(ExceptionHandler::class)->render($request, $e);
        }
        return TestResponse::fromBaseResponse($response);
    }
}
