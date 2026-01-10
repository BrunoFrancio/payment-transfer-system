<?php

namespace App\Http\Actions\Transfers;

use App\Http\Requests\Transfers\StoreTransferRequest;
use App\UseCases\Transfers\TransferMoneyUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StoreTransferAction
{
    private const DECIMAL_PATTERN = '/^\d+(\.\d{1,2})?$/';

    public function __invoke(StoreTransferRequest $request, TransferMoneyUseCase $useCase): JsonResponse
    {
        $value = (string) $request->input('value');
        $amountCents = $this->toCents($value);

        $tx = $useCase->execute(
            amountCents: $amountCents,
            payerId: (string) $request->input('payer'),
            payeeId: (string) $request->input('payee'),
        );

        return response()->json([
            'transactionId' => $tx->id,
            'status' => $tx->status,
            'amount_cents' => $tx->amount_cents,
            'notification_status' => $tx->notification_status,
        ], 201);
    }

    private function toCents(string $value): int
    {
        $normalized = str_replace(',', '.', trim($value));

        if (!preg_match(self::DECIMAL_PATTERN, $normalized)) {
            throw ValidationException::withMessages(['value' => 'Formato inválido. Use até 2 casas decimais.']);
        }

        $parts = explode('.', $normalized, 2);
        $reais = (int) $parts[0];
        $centavos = isset($parts[1]) ? (int) str_pad($parts[1], 2, '0') : 0;

        return $reais * 100 + $centavos;
    }
}
