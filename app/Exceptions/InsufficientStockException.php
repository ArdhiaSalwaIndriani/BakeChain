<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly string $materialName)
    {
        parent::__construct("Stok {$materialName} yang belum kedaluwarsa tidak mencukupi.");
    }

    /** Laravel memanggil method ini otomatis saat exception tidak tertangkap. */
    public function render(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
                'errors' => ['stok' => [$this->getMessage()]],
            ], 422);
        }

        return back()
            ->withInput()
            ->withErrors(['stok' => $this->getMessage()]);
    }
}