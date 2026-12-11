<?php

namespace Tests\Feature\Params;

use App\Services\ParameterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;
use Tests\TestCase;

class ParameterServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $tmpDir;
    private ParameterService $service;
    private mixed $originalValue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpDir = sys_get_temp_dir().'/iuhm-params-'.uniqid();
        mkdir($this->tmpDir, 0777, true);
        foreach (['general', 'finance', 'students', 'documents'] as $file) {
            copy(config_path("params/{$file}.php"), "{$this->tmpDir}/{$file}.php");
        }
        $this->service = new ParameterService($this->tmpDir);
        $this->originalValue = Config::get('params.general.pagination.default.value');
    }

    protected function tearDown(): void
    {
        Config::set('params.general.pagination.default.value', $this->originalValue);
        foreach (glob($this->tmpDir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tmpDir);
        parent::tearDown();
    }

    public function test_get_returns_configured_default(): void
    {
        $this->assertSame(15, $this->service->int('general.pagination.default', 99));
        $this->assertSame(2048, $this->service->int('documents.upload.image_max_kb', 1));
    }

    public function test_set_rewrites_file_safely_and_applies_immediately(): void
    {
        $this->service->set('general.pagination.default', 42);

        $this->assertSame(42, $this->service->int('general.pagination.default', 15));

        $data = require "{$this->tmpDir}/general.php";
        $this->assertSame(42, $data['categories']['pagination']['parameters']['default']['value']);
        $this->assertSame(15, $data['categories']['pagination']['parameters']['default']['default']);
    }

    public function test_set_rejects_out_of_range_and_unknown_keys(): void
    {
        try {
            $this->service->set('general.pagination.default', 0);
            $this->fail('Expected InvalidArgumentException for value below min.');
        } catch (InvalidArgumentException) {
            $this->assertSame(15, $this->service->int('general.pagination.default', 99));
        }

        $this->expectException(InvalidArgumentException::class);
        $this->service->set('general.unknown.key', 1);
    }

    public function test_set_rejects_php_code_in_string_values(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->set('finance.references.revenue_prefix', '<?php echo 1;');
    }

    public function test_setmany_is_atomic_on_validation_error(): void
    {
        $before = file_get_contents("{$this->tmpDir}/general.php");

        try {
            $this->service->setMany([
                'general.pagination.default' => 33,
                'general.pagination.max' => 0,
            ]);
            $this->fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            $this->assertSame($before, file_get_contents("{$this->tmpDir}/general.php"));
        }
    }

    public function test_select_values_are_restricted_to_options(): void
    {
        $this->assertNotNull($this->service->validateValue('students.workflow.unlock_on_status', 'nope'));
        $this->assertNull($this->service->validateValue('students.workflow.unlock_on_status', 'submitted'));
    }

    public function test_restore_default(): void
    {
        $this->service->set('general.pagination.default', 77);
        $this->assertSame(77, $this->service->int('general.pagination.default', 15));

        $this->service->restoreDefault('general.pagination.default');
        $this->assertSame(15, $this->service->int('general.pagination.default', 99));
    }

    public function test_import_rejects_unknown_keys_without_applying(): void
    {
        $result = $this->service->import([
            'general.pagination.default' => 21,
            'unknown.key.here' => 1,
        ]);

        $this->assertSame(0, $result['applied']);
        $this->assertArrayHasKey('unknown.key.here', $result['errors']);
        $this->assertSame(15, $this->service->int('general.pagination.default', 99));
    }

    public function test_export_import_roundtrip(): void
    {
        $export = $this->service->export();
        $this->assertArrayHasKey('general.pagination.default', $export);

        $result = $this->service->import(['general.pagination.default' => 18]);
        $this->assertSame(1, $result['applied']);
        $this->assertSame(18, $this->service->int('general.pagination.default', 15));
    }
}
