<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use ZipArchive;

abstract class TestCase extends BaseTestCase
{
    /**
     * Lee el .xlsx descargado y devuelve sus filas como texto "celda|celda|…"
     * (más fácil de comparar en los tests).
     *
     * @return list<string>
     */
    protected function filasExcel(TestResponse $res): array
    {
        $res->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()) === true, 'El archivo no es un .xlsx válido');
        $xml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $this->assertNotFalse(simplexml_load_string($zip->getFromName('xl/styles.xml')), 'styles.xml inválido');
        $zip->close();

        $filas = [];
        foreach ($xml->sheetData->row as $row) {
            $celdas = [];
            foreach ($row->c as $c) {
                $celdas[] = (string) $c['t'] === 'inlineStr' ? (string) $c->is->t : (string) $c->v;
            }
            $filas[] = implode('|', $celdas);
        }

        return $filas;
    }

    protected function assertFilaExcel(string $esperada, array $filas): void
    {
        $this->assertTrue(
            collect($filas)->contains(fn ($f) => str_contains($f, $esperada)),
            "No se encontró la fila «{$esperada}» en:\n".implode("\n", $filas)
        );
    }
}
