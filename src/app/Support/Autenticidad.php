<?php

namespace App\Support;

use App\Models\Producto;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\DB;

/**
 * Códigos de autenticidad de los productos.
 *
 * Cada producto tiene un código único e impredecible (p. ej. CVZ-7KQ2-M9XA-4HTD)
 * impreso como QR en su etiqueta. El QR abre /verificar/{código}, donde cualquiera
 * puede confirmar que el producto es original de COMVERZA. El código es aleatorio
 * (31^12 combinaciones), así que no se puede adivinar ni deducir del SKU.
 */
class Autenticidad
{
    /** Sin 0/O, 1/I/L para evitar confusiones al teclearlo a mano. */
    private const ALFABETO = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public const PATRON = '/^CVZ-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/';

    /** Genera un código nuevo que no exista todavía en la tabla de productos. */
    public static function generarCodigo(): string
    {
        do {
            $bloques = [];
            for ($b = 0; $b < 3; $b++) {
                $bloque = '';
                for ($i = 0; $i < 4; $i++) {
                    $bloque .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
                }
                $bloques[] = $bloque;
            }
            $codigo = 'CVZ-'.implode('-', $bloques);
        } while (DB::table('productos')->where('codigo_verificacion', $codigo)->exists());

        return $codigo;
    }

    /** Acepta el código como lo teclee la persona: minúsculas, sin guiones o con espacios. */
    public static function normalizar(string $texto): ?string
    {
        $limpio = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $texto));
        if (strlen($limpio) === 15 && str_starts_with($limpio, 'CVZ')) {
            $limpio = substr($limpio, 3);
        }
        if (strlen($limpio) !== 12) {
            return null;
        }
        $codigo = 'CVZ-'.implode('-', str_split($limpio, 4));

        return preg_match(self::PATRON, $codigo) ? $codigo : null;
    }

    /** Página pública /verificar, con la dirección configurada en VERIFICACION_URL si existe. */
    public static function base(): string
    {
        $raiz = rtrim((string) config('services.verificacion.url'), '/');

        return $raiz !== '' ? $raiz.'/verificar' : route('verificar');
    }

    public static function url(Producto $producto): string
    {
        return self::base().'/'.$producto->codigo_verificacion;
    }

    public static function qrSvg(Producto $producto, int $tamano = 260): string
    {
        return (new Builder(writer: new SvgWriter, data: self::url($producto), size: $tamano, margin: 8))
            ->build()->getString();
    }

    /** PNG en data-URI: DomPDF lo dibuja de forma más fiable que el SVG. */
    public static function qrDataUri(Producto $producto, int $tamano = 300): string
    {
        return (new Builder(writer: new PngWriter, data: self::url($producto), size: $tamano, margin: 4))
            ->build()->getDataUri();
    }
}
