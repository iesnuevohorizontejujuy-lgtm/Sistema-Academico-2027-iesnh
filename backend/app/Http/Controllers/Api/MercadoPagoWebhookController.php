<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MercadoPagoWebhookConfigException;
use App\Exceptions\MercadoPagoWebhookSignatureException;
use App\Http\Controllers\Controller;
use App\Services\Pagos\MercadoPagoWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MercadoPagoWebhookController extends Controller
{
    public function __construct(
        private readonly MercadoPagoWebhookService $webhookService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $topic = (string) ($request->input('type') ?? $request->query('type') ?? $request->input('topic') ?? $request->query('topic') ?? '');

        if ($topic !== 'payment') {
            return response()->json(['status' => 'ignored']);
        }

        $dataId = $request->query('data_id')
            ?? $request->query('data.id')
            ?? $request->input('data.id')
            ?? $request->query('id')
            ?? $request->input('id');

        $dataIdString = $dataId !== null ? (string) $dataId : null;

        try {
            $this->webhookService->verifySignature($request, $dataIdString);
        } catch (MercadoPagoWebhookConfigException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        } catch (MercadoPagoWebhookSignatureException $exception) {
            return response()->json(['message' => $exception->getMessage()], 401);
        }

        if ($dataIdString === null || $dataIdString === '') {
            return response()->json(['message' => 'Identificador de pago faltante.'], 422);
        }

        $result = $this->webhookService->processPaymentNotification($dataIdString);

        return response()->json($result);
    }
}
