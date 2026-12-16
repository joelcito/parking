<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use InvalidArgumentException;

class FacturaXmlService
{
    public function requiereExcepcionOffline(int $tipoDocumento): bool
    {
        return $tipoDocumento === 5;
    }

    public function validarCuf(string $xml, string $cuf): void
    {
        $documento = new DOMDocument;
        if (! $documento->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $documento->doctype
            || $documento->getElementsByTagName('cabecera')->item(0)?->getElementsByTagName('cuf')->item(0)?->textContent !== $cuf) {
            throw new \RuntimeException('XML inválido o CUF distinto al registrado para '.$cuf.'. Revisa la factura antes de enviar.');
        }
    }

    /** @param array<string, scalar|null> $cabecera
     * @param  list<array<string, scalar|null>>  $detalles
     */
    public function construir(array $cabecera, array $detalles): string
    {
        $documento = new DOMDocument('1.0', 'UTF-8');
        $documento->standalone = true;
        $raiz = $documento->createElement('facturaComputarizadaCompraVenta');
        $raiz->setAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'xsi:noNamespaceSchemaLocation', 'facturaComputarizadaCompraVenta.xsd');
        $documento->appendChild($raiz);
        $this->agregarNodo($documento, $raiz, 'cabecera', $cabecera);
        foreach ($detalles as $detalle) {
            $this->agregarNodo($documento, $raiz, 'detalle', $detalle);
        }

        return $documento->saveXML();
    }

    /** @param array<string, scalar|null> $valores */
    private function agregarNodo(DOMDocument $documento, DOMElement $raiz, string $nombre, array $valores): void
    {
        $grupo = $documento->createElement($nombre);
        $raiz->appendChild($grupo);
        foreach ($valores as $nombreCampo => $valor) {
            $campo = $documento->createElement($nombreCampo);
            if ($valor === null) {
                $campo->setAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'xsi:nil', 'true');
            } else {
                $campo->appendChild($documento->createTextNode((string) $valor));
            }
            $grupo->appendChild($campo);
        }
    }

    public function generarCuf(string $nit, string $fecha, int $sucursal, int $emision, int $numero, int $puntoVenta, string $control): string
    {
        if (! ctype_digit($nit) || strlen($nit) > 13 || $numero < 1 || $numero > 9999999999 || $sucursal < 0 || $sucursal > 9999 || $puntoVenta < 0 || $puntoVenta > 9999 || ! in_array($emision, [1, 2], true)) {
            throw new InvalidArgumentException('Los datos para generar el CUF no son válidos.');
        }
        $cadena = str_pad($nit, 13, '0', STR_PAD_LEFT)
            .preg_replace('/[^0-9]/', '', $fecha)
            .str_pad((string) $sucursal, 4, '0', STR_PAD_LEFT)
            .'2'.$emision.'1'.'01'
            .str_pad((string) $numero, 10, '0', STR_PAD_LEFT)
            .str_pad((string) $puntoVenta, 4, '0', STR_PAD_LEFT);
        $suma = 0;
        $multiplicador = 2;
        for ($indice = strlen($cadena) - 1; $indice >= 0; $indice--) {
            $suma += (int) $cadena[$indice] * $multiplicador;
            $multiplicador = $multiplicador === 9 ? 2 : $multiplicador + 1;
        }
        $cadena .= (string) (($suma % 11) === 10 ? 1 : $suma % 11);
        $hexadecimal = '';
        do {
            $cociente = '';
            $resto = 0;
            foreach (str_split($cadena) as $digito) {
                $valor = $resto * 10 + (int) $digito;
                $cociente .= (string) intdiv($valor, 16);
                $resto = $valor % 16;
            }
            $hexadecimal = strtoupper(dechex($resto)).$hexadecimal;
            $cadena = ltrim($cociente, '0');
        } while ($cadena !== '');

        return $hexadecimal.$control;
    }
}
