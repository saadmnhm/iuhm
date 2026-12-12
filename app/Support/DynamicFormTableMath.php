<?php

namespace App\Support;

use App\Models\DynamicFormTable;
use App\Models\DynamicFormTableRow;
use Illuminate\Support\Collection;

/**
 * Computes totals and calculated row values for dynamic form tables.
 *
 * A calculated row pulls the total of another table for the same column key,
 * so a "Résultat" table can display "Recettes" and "Dépenses" from the two
 * previous tables and end with the difference (total_sign = -1 on Dépenses).
 */
class DynamicFormTableMath
{
    /**
     * Build a table_key => DynamicFormTable map for a whole form.
     */
    public static function tablesFor(mixed $form): Collection
    {
        if ($form instanceof Collection) {
            return $form->keyBy('table_key');
        }

        if ($form === null) {
            return collect();
        }

        return collect($form->steps ?? [])
            ->flatMap(fn ($step) => $step->tables ?? collect())
            ->keyBy('table_key');
    }

    /**
     * Total of one column across every row of the table.
     */
    public static function total(
        DynamicFormTable $table,
        string $columnKey,
        array $tableData,
        Collection $tables,
        array $visited = []
    ): float {
        $key = $table->table_key;

        if (in_array($key, $visited, true)) {
            return 0.0;
        }

        $visited[] = $key;

        if ($table->has_dynamic_rows) {
            $total = 0.0;
            foreach ($tableData[$key] ?? [] as $row) {
                $total += (float) ($row[$columnKey] ?? 0);
            }

            return $total;
        }

        $total = 0.0;
        foreach (($table->fixedRows ?? collect()) as $index => $row) {
            $total += self::totalContribution($table, $row, (int) $index, $columnKey, $tableData, $tables, $visited);
        }

        return $total;
    }

    /**
     * Value displayed in one cell of a fixed row.
     */
    public static function rowValue(
        DynamicFormTable $table,
        DynamicFormTableRow $row,
        int $rowIndex,
        string $columnKey,
        array $tableData,
        Collection $tables,
        array $visited = []
    ): float {
        if ($row->is_heading) {
            return 0.0;
        }

        if ($row->isComputed()) {
            $source = $tables->get($row->sourceTableKey());

            if (! $source) {
                return 0.0;
            }

            return $row->multiplier() * self::total($source, $columnKey, $tableData, $tables, $visited);
        }

        return (float) ($tableData[$table->table_key][$rowIndex][$columnKey] ?? 0);
    }

    /**
     * Value used when summing the total row (applies the total +/- sign).
     */
    public static function totalContribution(
        DynamicFormTable $table,
        DynamicFormTableRow $row,
        int $rowIndex,
        string $columnKey,
        array $tableData,
        Collection $tables,
        array $visited = []
    ): float {
        if ($row->is_heading) {
            return 0.0;
        }

        return $row->totalSign() * self::rowValue($table, $row, $rowIndex, $columnKey, $tableData, $tables, $visited);
    }
}
