<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export CSV lisible par Excel (UTF-8 avec BOM, séparateur « ; »), par paquets pour ne pas charger toute la table.
 * Les cellules commençant par = + - @ sont neutralisées (injection de formules).
 */
final class CsvExport
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, callable(TModel): (string|int|float|null)>  $columns  en-tête => valeur
     */
    public static function download(string $filename, Builder $query, array $columns): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $columns): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_keys($columns), ';', '"', '');
            $query->chunkById(500, function ($rows) use ($out, $columns): void {
                foreach ($rows as $row) {
                    fputcsv($out, array_map(fn (callable $c) => self::cell($c($row)), array_values($columns)), ';', '"', '');
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function cell(string|int|float|null $value): string
    {
        $v = (string) ($value ?? '');

        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($v) ? "'".$v : $v;
    }
}
