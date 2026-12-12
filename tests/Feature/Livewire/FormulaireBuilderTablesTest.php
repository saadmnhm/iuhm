<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Admin\Formulaire\FormulaireBuilder;
use App\Models\DynamicForm;
use App\Models\DynamicFormStep;
use App\Models\DynamicFormTable;
use App\Models\DynamicFormTableColumn;
use App\Models\DynamicFormTableRow;
use App\Support\DynamicFormTableMath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FormulaireBuilderTablesTest extends TestCase
{
    use RefreshDatabase;

    private function makeFormAndStep(): array
    {
        $form = DynamicForm::create([
            'title' => 'Formulaire budget',
            'slug' => 'formulaire-budget',
        ]);

        $step = DynamicFormStep::create([
            'dynamic_form_id' => $form->id,
            'title' => 'Étape 1',
            'step_number' => 1,
            'sort_order' => 1,
        ]);

        return [$form, $step];
    }

    private function makeTable(DynamicFormStep $step, string $key, array $rows): DynamicFormTable
    {
        $table = DynamicFormTable::create([
            'dynamic_form_step_id' => $step->id,
            'title' => ucfirst($key),
            'table_key' => $key,
            'sort_order' => 1,
        ]);

        DynamicFormTableColumn::create([
            'dynamic_form_table_id' => $table->id,
            'header' => 'Année 1',
            'column_key' => 'year_1',
            'input_type' => 'number',
            'is_totaled' => true,
            'sort_order' => 1,
        ]);

        foreach ($rows as $index => $row) {
            DynamicFormTableRow::create([
                'dynamic_form_table_id' => $table->id,
                'label' => $row['label'],
                'is_heading' => $row['heading'] ?? false,
                'indent' => $row['indent'] ?? 0,
                'total_sign' => $row['sign'] ?? 1,
                'calculation' => $row['calculation'] ?? null,
                'sort_order' => $index + 1,
            ]);
        }

        return $table;
    }

    public function test_the_builder_saves_the_row_header_total_label_and_computed_rows(): void
    {
        [$form, $step] = $this->makeFormAndStep();

        $component = Livewire::test(FormulaireBuilder::class, ['id' => $form->id])
            ->call('openTableModal', $step->id)
            ->set('tableForm.title', 'Résultat')
            ->set('tableForm.table_key', 'resultat')
            ->set('tableForm.row_header', 'Bilan')
            ->set('tableForm.row_header_ar', 'النتيجة')
            ->set('tableForm.has_total_row', true)
            ->set('tableForm.total_label', 'Résultat net')
            ->set('tableForm.total_label_ar', 'النتيجة النهائية')
            ->call('saveTable', false);

        $table = DynamicFormTable::where('table_key', 'resultat')->firstOrFail();

        $this->assertSame('Bilan', $table->row_header);
        $this->assertSame('النتيجة', $table->row_header_ar);
        $this->assertSame('Résultat net', $table->total_label);
        $this->assertSame('النتيجة النهائية', $table->total_label_ar);
        $this->assertFalse($table->has_dynamic_rows);

        $component->call('openRowModal', $table->id)
            ->set('rowForm.label', 'Recettes')
            ->set('rowForm.type', 'computed')
            ->set('rowForm.source_table_key', 'recettes')
            ->set('rowForm.multiplier', 1)
            ->set('rowForm.total_sign', 1)
            ->call('saveRow');

        $row = DynamicFormTableRow::where('dynamic_form_table_id', $table->id)->firstOrFail();

        $this->assertTrue($row->isComputed());
        $this->assertSame('recettes', $row->sourceTableKey());
        $this->assertSame(1, $row->totalSign());
    }

    public function test_the_builder_saves_heading_and_indented_rows(): void
    {
        [, $step] = $this->makeFormAndStep();

        $table = $this->makeTable($step, 'depenses', []);

        Livewire::test(FormulaireBuilder::class, ['id' => $table->step->dynamic_form_id])
            ->call('openRowModal', $table->id)
            ->set('rowForm.label', 'Dépenses')
            ->set('rowForm.type', 'heading')
            ->call('saveRow')
            ->call('openRowModal', $table->id)
            ->set('rowForm.label', 'Loyer')
            ->set('rowForm.type', 'input')
            ->set('rowForm.indent', 1)
            ->call('saveRow');

        $rows = DynamicFormTableRow::where('dynamic_form_table_id', $table->id)->orderBy('sort_order')->get();

        $this->assertTrue($rows[0]->is_heading);
        $this->assertSame(1, (int) $rows[1]->indent);
    }

    public function test_computed_rows_and_the_total_row_use_the_source_tables(): void
    {
        [$form, $step] = $this->makeFormAndStep();

        $income = $this->makeTable($step, 'recettes', [
            ['label' => 'Ventes'],
            ['label' => 'Subventions'],
        ]);

        $expense = $this->makeTable($step, 'depenses', [
            ['label' => 'Achats'],
            ['label' => 'Loyer'],
        ]);

        $result = $this->makeTable($step, 'resultat', [
            ['label' => 'Recettes', 'calculation' => ['source_table_key' => 'recettes', 'multiplier' => 1], 'sign' => 1],
            ['label' => 'Dépenses', 'calculation' => ['source_table_key' => 'depenses', 'multiplier' => 1], 'sign' => -1],
        ]);

        $form->load('steps.tables.columns', 'steps.tables.fixedRows');
        $result->load('fixedRows');
        $tables = DynamicFormTableMath::tablesFor($form);

        $tableData = [
            'recettes' => [
                ['year_1' => 100],
                ['year_1' => 50],
            ],
            'depenses' => [
                ['year_1' => 30],
                ['year_1' => 20],
            ],
        ];

        $this->assertSame(
            150.0,
            DynamicFormTableMath::rowValue($result, $result->fixedRows[0], 0, 'year_1', $tableData, $tables)
        );
        $this->assertSame(
            50.0,
            DynamicFormTableMath::rowValue($result, $result->fixedRows[1], 1, 'year_1', $tableData, $tables)
        );
        // Recettes (150) - Dépenses (50) = 100
        $this->assertSame(
            100.0,
            DynamicFormTableMath::total($result, 'year_1', $tableData, $tables)
        );
    }

    public function test_heading_rows_are_not_counted_in_the_total(): void
    {
        [, $step] = $this->makeFormAndStep();

        $table = $this->makeTable($step, 'recettes', [
            ['label' => 'Produits', 'heading' => true],
            ['label' => 'Ventes'],
            ['label' => 'Subventions', 'indent' => 1],
        ]);

        $table->load('fixedRows');
        $tables = DynamicFormTableMath::tablesFor(DynamicFormTable::query()->get());

        $tableData = [
            'recettes' => [
                ['year_1' => 0],
                ['year_1' => 100],
                ['year_1' => 25],
            ],
        ];

        $this->assertSame(125.0, DynamicFormTableMath::total($table, 'year_1', $tableData, $tables));
    }
}
