<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'pagos';

    protected $fillable = [
        'pedido_id', 'proveedor', 'modo', 'orden_id', 'captura_id', 'estado', 'moneda',
        'subtotal', 'iva', 'monto', 'pagador_email', 'cliente', 'items', 'respuesta',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'iva' => 'decimal:2',
        'monto' => 'decimal:2',
        'cliente' => 'array',
        'items' => 'array',
        'respuesta' => 'array',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function getModoTextoAttribute(): string
    {
        return match ($this->modo) {
            'sandbox' => 'PayPal Sandbox',
            'simulacion' => 'PayPal (simulación)',
            default => 'PayPal',
        };
    }
}
