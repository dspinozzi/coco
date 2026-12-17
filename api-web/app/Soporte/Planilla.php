<?php

namespace App\Soporte;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Una planilla para exportar (07-interfaces.md, I-3): encabezados, filas y,
 * al final, filas de totales en negrita. La misma planilla sale en dos
 * formatos, así el reporte se arma una sola vez:
 *
 *  - CSV para Excel en español: separador ";", coma decimal, BOM UTF-8 y
 *    fin de línea CRLF (doble clic y se abre bien, con acentos).
 *  - XLSX con la librería openspout/openspout: una hoja, encabezados en
 *    negrita y los números como números de verdad (se pueden sumar en
 *    Excel), con formato de 2 o 3 decimales.
 *
 * Los números se cargan con Planilla::numero(valor, decimales); todo lo
 * demás es texto.
 */
final class Planilla
{
    /** @var list<array{celdas: list<mixed>, negrita: bool}> */
    private array $filas = [];

    /** @param  list<string>  $encabezados */
    public function __construct(private string $titulo, private array $encabezados) {}

    /**
     * Celda numérica. Se guarda el valor y cuántos decimales mostrar: 3 para
     * cantidades en kg o litros, 0 para unidades enteras, 2 para dinero.
     *
     * @return array{numero: float|int, decimales: int}
     */
    public static function numero(float|int $valor, int $decimales): array
    {
        return ['numero' => $valor, 'decimales' => $decimales];
    }

    /** @param  list<mixed>  $celdas */
    public function fila(array $celdas): self
    {
        $this->filas[] = ['celdas' => $celdas, 'negrita' => false];

        return $this;
    }

    /** Fila de totales (en el XLSX va en negrita). @param  list<mixed>  $celdas */
    public function total(array $celdas): self
    {
        $this->filas[] = ['celdas' => $celdas, 'negrita' => true];

        return $this;
    }

    public function separador(): self
    {
        $this->filas[] = ['celdas' => [], 'negrita' => false];

        return $this;
    }

    // ------------------------------------------------------------------ CSV

    public function csv(): string
    {
        // Comillas solo cuando hacen falta (un texto con ";", comillas o
        // saltos de línea): así el archivo también se lee bien a mano.
        $celda = function ($valor): string {
            if (is_array($valor)) {
                return number_format($valor['numero'], $valor['decimales'], ',', '');
            }
            $texto = (string) $valor;

            return preg_match('/[;"\r\n]/', $texto) ? '"'.str_replace('"', '""', $texto).'"' : $texto;
        };

        $csv = implode(';', array_map($celda, $this->encabezados))."\r\n";
        foreach ($this->filas as $fila) {
            $csv .= implode(';', array_map($celda, $fila['celdas']))."\r\n";
        }

        return "\u{FEFF}".$csv;
    }

    // ------------------------------------------------------------------ XLSX

    /** Escribe el XLSX en un archivo temporal y devuelve su ruta. */
    public function xlsx(): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'coco').'.xlsx';

        $opciones = new Options;
        // Anchos aproximados: la primera columna (nombres) más ancha.
        $opciones->setColumnWidth(28, 1);
        if (count($this->encabezados) > 1) {
            $opciones->setColumnWidthForRange(16, 2, count($this->encabezados));
        }

        $planilla = new Writer($opciones);
        $planilla->openToFile($ruta);
        // El nombre de la hoja admite hasta 31 caracteres.
        $planilla->getCurrentSheet()->setName(mb_substr($this->titulo, 0, 31));

        $negrita = new Style(fontBold: true);
        $planilla->addRow(Row::fromValuesWithStyle($this->encabezados, $negrita));
        foreach ($this->filas as $fila) {
            $celdas = [];
            foreach ($fila['celdas'] as $valor) {
                $estilo = new Style(fontBold: $fila['negrita']);
                if (is_array($valor)) {
                    // Formato de Excel: "#,##0.000" muestra 1.234,500 en una PC en español.
                    $formato = $valor['decimales'] > 0 ? '#,##0.'.str_repeat('0', $valor['decimales']) : '#,##0';
                    $celdas[] = Cell::fromValue($valor['numero'], $estilo->withFormat($formato));
                } else {
                    $celdas[] = Cell::fromValue((string) $valor, $estilo);
                }
            }
            $planilla->addRow(new Row($celdas));
        }
        $planilla->close();

        return $ruta;
    }

    /**
     * Respuesta de descarga en el formato pedido ("csv" o "xlsx"). El
     * archivo XLSX temporal se borra después de enviarlo.
     *
     * @param  string  $nombre  nombre del archivo sin extensión
     */
    public function descarga(string $formato, string $nombre): Response
    {
        if ($formato === 'xlsx') {
            return (new BinaryFileResponse($this->xlsx(), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]))->setContentDisposition('attachment', "{$nombre}.xlsx")->deleteFileAfterSend();
        }

        return response($this->csv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombre}.csv\"",
        ]);
    }
}
