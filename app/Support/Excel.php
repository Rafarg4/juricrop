<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Genera planillas .xlsx con formato (sin dependencias: arma el archivo con ZipArchive).
 *
 *   Excel::crear('Pagos')
 *       ->titulo('Pagos recibidos', 'Del 01/12/2026 al 15/12/2026')
 *       ->columnas(['Recibo' => 10, 'Cliente' => 28, 'Monto' => 14])
 *       ->fila(['000012', 'López, Ana', Excel::num(570, 2)])
 *       ->totales(['Total', '', Excel::num(570, 2)])
 *       ->descargar('pagos.xlsx');
 *
 * Los montos se pasan con Excel::num($valor, $decimales) para que Excel los trate como números
 * (se pueden sumar y filtrar) y se muestren con separador de miles.
 */
class Excel
{
    // Índices de estilo (orden de <cellXfs> en styles.xml).
    private const TITULO = 1;
    private const SUBTITULO = 2;
    private const ENCABEZADO = 3;
    private const TEXTO = 4;
    private const NUM0 = 5;
    private const NUM2 = 6;
    private const TOTAL_TEXTO = 7;
    private const TOTAL_NUM0 = 8;
    private const TOTAL_NUM2 = 9;
    private const TEXTO_ROJO = 10;

    private string $titulo = '';
    private string $subtitulo = '';
    /** @var array<string, int> nombre => ancho */
    private array $columnas = [];
    private array $filas = [];
    private array $totales = [];

    private function __construct(private string $hoja) {}

    public static function crear(string $hoja = 'Hoja1'): self
    {
        return new self(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $hoja), 0, 31));
    }

    /** Valor numérico con su cantidad de decimales (0 = guaraníes, 2 = dólares). */
    public static function num(float|int|string|null $valor, int $decimales = 2): array
    {
        return ['n' => round((float) $valor, $decimales), 'd' => $decimales];
    }

    /** Texto resaltado en rojo (ej. "Anulado"). */
    public static function rojo(?string $texto): array
    {
        return ['rojo' => (string) $texto];
    }

    public function titulo(string $titulo, string $subtitulo = ''): self
    {
        $this->titulo = $titulo;
        $this->subtitulo = $subtitulo;

        return $this;
    }

    /** @param  array<string, int>  $columnas  nombre => ancho aproximado en caracteres */
    public function columnas(array $columnas): self
    {
        $this->columnas = $columnas;

        return $this;
    }

    public function fila(array $celdas): self
    {
        $this->filas[] = array_values($celdas);

        return $this;
    }

    public function totales(array $celdas): self
    {
        $this->totales[] = array_values($celdas);

        return $this;
    }

    public function descargar(string $nombre): BinaryFileResponse
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        $this->guardar($ruta);

        return response()->download($ruta, $nombre, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function guardar(string $ruta): void
    {
        $zip = new ZipArchive;
        $zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rels());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $this->estilos());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->hojaXml());
        $zip->close();
    }

    // ------------------------------------------------------------------

    private function filaEncabezado(): int
    {
        return $this->titulo === '' ? 1 : ($this->subtitulo === '' ? 3 : 4);
    }

    private function ultimaColumna(): string
    {
        return self::letra(max(count($this->columnas), 1));
    }

    private function hojaXml(): string
    {
        $enc = $this->filaEncabezado();
        $ultCol = $this->ultimaColumna();
        $ultFila = $enc + count($this->filas);

        $cols = '';
        $i = 1;
        foreach ($this->columnas as $ancho) {
            $cols .= '<col min="'.$i.'" max="'.$i.'" width="'.($ancho + 2).'" customWidth="1"/>';
            $i++;
        }

        $xml = '';
        if ($this->titulo !== '') {
            $xml .= '<row r="1" ht="24" customHeight="1">'.$this->celda('A1', $this->titulo, self::TITULO).'</row>';
            if ($this->subtitulo !== '') {
                $xml .= '<row r="2">'.$this->celda('A2', $this->subtitulo, self::SUBTITULO).'</row>';
            }
        }

        $xml .= '<row r="'.$enc.'" ht="30" customHeight="1">';
        $c = 1;
        foreach (array_keys($this->columnas) as $nombre) {
            $xml .= $this->celda(self::letra($c++).$enc, $nombre, self::ENCABEZADO);
        }
        $xml .= '</row>';

        $r = $enc;
        foreach ($this->filas as $fila) {
            $xml .= $this->filaXml(++$r, $fila, false);
        }
        foreach ($this->totales as $fila) {
            $xml .= $this->filaXml(++$r, $fila, true);
        }

        $merge = $this->titulo !== ''
            ? '<mergeCells count="'.($this->subtitulo !== '' ? 2 : 1).'"><mergeCell ref="A1:'.$ultCol.'1"/>'
                .($this->subtitulo !== '' ? '<mergeCell ref="A2:'.$ultCol.'2"/>' : '').'</mergeCells>'
            : '';
        $filtro = $this->filas ? '<autoFilter ref="A'.$enc.':'.$ultCol.$ultFila.'"/>' : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' // al imprimir: todo el ancho en una hoja
            .'<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            .'<pane ySplit="'.$enc.'" topLeftCell="A'.($enc + 1).'" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="16"/>'
            .($cols ? '<cols>'.$cols.'</cols>' : '')
            .'<sheetData>'.$xml.'</sheetData>'
            .$filtro.$merge
            .'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';
    }

    private function filaXml(int $r, array $celdas, bool $total): string
    {
        $xml = '<row r="'.$r.'">';
        // Completar hasta la cantidad de columnas para que los bordes queden parejos.
        $celdas = array_pad($celdas, count($this->columnas), '');
        foreach ($celdas as $i => $valor) {
            $ref = self::letra($i + 1).$r;
            if (is_array($valor) && array_key_exists('n', $valor)) {
                $estilo = $valor['d'] > 0 ? ($total ? self::TOTAL_NUM2 : self::NUM2) : ($total ? self::TOTAL_NUM0 : self::NUM0);
                $xml .= '<c r="'.$ref.'" s="'.$estilo.'"><v>'.$valor['n'].'</v></c>';
            } elseif (is_array($valor) && array_key_exists('rojo', $valor)) {
                $xml .= $this->celda($ref, $valor['rojo'], self::TEXTO_ROJO);
            } else {
                $xml .= $this->celda($ref, (string) $valor, $total ? self::TOTAL_TEXTO : self::TEXTO);
            }
        }

        return $xml.'</row>';
    }

    private function celda(string $ref, string $texto, int $estilo): string
    {
        if ($texto === '') {
            return '<c r="'.$ref.'" s="'.$estilo.'"/>';
        }
        // Quitar caracteres de control que invalidan el XML.
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $texto);

        return '<c r="'.$ref.'" s="'.$estilo.'" t="inlineStr"><is><t xml:space="preserve">'
            .htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
    }

    private static function letra(int $n): string
    {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m).$s;
            $n = intdiv($n - 1, 26);
        }

        return $s;
    }

    private function estilos(): string
    {
        $borde = '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right>'
            .'<top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>';
        $bordeEnc = '<border><left style="thin"><color rgb="FF4338CA"/></left><right style="thin"><color rgb="FF4338CA"/></right>'
            .'<top style="thin"><color rgb="FF4338CA"/></top><bottom style="thin"><color rgb="FF4338CA"/></bottom><diagonal/></border>';
        $bordeTot = '<border><left style="thin"><color rgb="FFC7D2FE"/></left><right style="thin"><color rgb="FFC7D2FE"/></right>'
            .'<top style="medium"><color rgb="FF4F46E5"/></top><bottom style="thin"><color rgb="FFC7D2FE"/></bottom><diagonal/></border>';

        $xf = fn ($num, $font, $fill, $border, $extra = '') => '<xf numFmtId="'.$num.'" fontId="'.$font.'" fillId="'.$fill.'" borderId="'.$border.'"'
            .' applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            .'<alignment vertical="center"'.$extra.'/></xf>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0"/><numFmt numFmtId="165" formatCode="#,##0.00"/></numFmts>'
            .'<fonts count="6">'
            .'<font><sz val="10"/><name val="Calibri"/><family val="2"/></font>'                                   // 0 normal
            .'<font><b/><sz val="15"/><color rgb="FF312E81"/><name val="Calibri"/><family val="2"/></font>'        // 1 título
            .'<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/><family val="2"/></font>'        // 2 subtítulo
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>'        // 3 encabezado
            .'<font><b/><sz val="10"/><color rgb="FF1E1B4B"/><name val="Calibri"/><family val="2"/></font>'        // 4 totales
            .'<font><b/><sz val="10"/><color rgb="FFE11D48"/><name val="Calibri"/><family val="2"/></font>'        // 5 rojo
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF4F46E5"/><bgColor indexed="64"/></patternFill></fill>'  // 2 violeta
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FF"/><bgColor indexed="64"/></patternFill></fill>'  // 3 violeta claro
            .'</fills>'
            .'<borders count="4"><border><left/><right/><top/><bottom/><diagonal/></border>'.$borde.$bordeEnc.$bordeTot.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="11">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'  // 0
            .$xf(0, 1, 0, 0)                                                   // 1 título
            .$xf(0, 2, 0, 0)                                                   // 2 subtítulo
            .$xf(0, 3, 2, 2, ' horizontal="center" wrapText="1"')              // 3 encabezado
            .$xf(0, 0, 0, 1)                                                   // 4 texto
            .$xf(164, 0, 0, 1)                                                 // 5 número sin decimales
            .$xf(165, 0, 0, 1)                                                 // 6 número con 2 decimales
            .$xf(0, 4, 3, 3)                                                   // 7 total texto
            .$xf(164, 4, 3, 3)                                                 // 8 total número 0
            .$xf(165, 4, 3, 3)                                                 // 9 total número 2
            .$xf(0, 5, 0, 1)                                                   // 10 texto rojo
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function workbook(): string
    {
        $enc = $this->filaEncabezado();
        $nombre = htmlspecialchars($this->hoja, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $filtro = $this->filas
            ? '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\''.str_replace("'", "''", $nombre).'\'!$A$'.$enc.':$'
                .$this->ultimaColumna().'$'.($enc + count($this->filas)).'</definedName></definedNames>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$nombre.'" sheetId="1" r:id="rId1"/></sheets>'.$filtro.'</workbook>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }
}
