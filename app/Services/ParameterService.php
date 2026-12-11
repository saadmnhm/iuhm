<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

/**
 * Single source of truth for application parameters.
 *
 * Parameters live in config/params/*.php (PHP arrays, NOT database).
 * Editing rewrites the target file with var_export() so user input can
 * never become executable PHP. Unknown keys are rejected (allow-list).
 */
class ParameterService
{
    public function __construct(
        protected string $basePath,
    ) {}

    public function basePath(): string
    {
        return $this->basePath;
    }

    /** Full catalog: [fileKey => [...categories...]] */
    public function catalog(): array
    {
        $catalog = Config::get('params', []);
        if (! is_array($catalog) || $catalog === []) {
            $catalog = [];
            foreach (glob($this->basePath.'/*.php') ?: [] as $file) {
                $data = require $file;
                if (is_array($data)) {
                    $catalog[pathinfo($file, PATHINFO_FILENAME)] = $data;
                }
            }
        }

        return is_array($catalog) ? $catalog : [];
    }

    /** Flat map dotKey => definition (with file/category/key parts). */
    public function definitions(): array
    {
        $definitions = [];
        foreach ($this->catalog() as $fileKey => $module) {
            foreach (($module['categories'] ?? []) as $categoryKey => $category) {
                foreach (($category['parameters'] ?? []) as $paramKey => $meta) {
                    $dotKey = "{$fileKey}.{$categoryKey}.{$paramKey}";
                    $definitions[$dotKey] = array_merge($meta, [
                        'key' => $dotKey,
                        'file' => $fileKey,
                        'module' => $module['module'] ?? $fileKey,
                        'module_label' => $module['label'] ?? $fileKey,
                        'category' => $categoryKey,
                        'category_label' => $category['label'] ?? $categoryKey,
                        'param' => $paramKey,
                        'default' => $meta['default'] ?? $meta['value'] ?? null,
                    ]);
                }
            }
        }

        return $definitions;
    }

    public function has(string $key): bool
    {
        return isset($this->definitions()[$key]);
    }

    public function definition(string $key): ?array
    {
        return $this->definitions()[$key] ?? null;
    }

    public function get(string $key, mixed $fallback = null): mixed
    {
        $definition = $this->definition($key);
        $value = Config::get("params.{$key}.value");
        if ($value === null) {
            $value = $definition['default'] ?? $fallback;
        }
        if ($value === null) {
            return $fallback;
        }

        return $this->cast($definition['type'] ?? 'string', $value);
    }

    public function int(string $key, int $fallback = 0): int
    {
        $value = $this->get($key, $fallback);

        return is_numeric($value) ? (int) $value : $fallback;
    }

    public function bool(string $key, bool $fallback = false): bool
    {
        $value = $this->get($key, $fallback);

        return is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function string(string $key, string $fallback = ''): string
    {
        $value = $this->get($key, $fallback);

        return is_scalar($value) ? (string) $value : $fallback;
    }

    /** Pagination bucket helper: perPage('default', 15) => general.pagination.default */
    public function perPage(string $bucket, int $fallback): int
    {
        $value = $this->int("general.pagination.{$bucket}", $fallback);
        $max = $this->int('general.pagination.max', 100);

        return max(1, min($value, max(1, $max)));
    }

    public function cast(string $type, mixed $value): mixed
    {
        return match ($type) {
            'boolean' => is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => is_numeric($value) ? (int) $value : $value,
            'decimal' => is_numeric($value) ? (float) $value : $value,
            'array', 'json' => $this->castArray($value),
            default => $value,
        };
    }

    protected function castArray(mixed $value): mixed
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $trimmed))));
        }

        return $value;
    }

    /** @return ?string error message, null when valid */
    public function validateValue(string $key, mixed $value): ?string
    {
        $definition = $this->definition($key);
        if (! $definition) {
            return "Paramètre inconnu : {$key}";
        }
        $type = $definition['type'] ?? 'string';

        if (is_string($value) && (str_contains($value, '<?php') || str_contains($value, '?>'))) {
            return 'Contenu interdit dans la valeur.';
        }

        return match ($type) {
            'boolean' => (is_bool($value) || in_array($value, [0, 1, '0', '1', 'true', 'false'], true))
                ? null : 'Valeur booléenne invalide.',
            'integer' => $this->validateNumber($definition, $value, true),
            'decimal' => $this->validateNumber($definition, $value, false),
            'string' => $this->validateString($definition, $value),
            'select' => $this->validateSelect($definition, $value),
            'date' => (is_string($value) && \DateTimeImmutable::createFromFormat('Y-m-d', $value)
                && \DateTimeImmutable::createFromFormat('Y-m-d', $value)->format('Y-m-d') === $value)
                ? null : 'Date invalide (format AAAA-MM-JJ).',
            'time' => (is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value))
                ? null : 'Heure invalide (format HH:MM).',
            'array' => is_array($this->castArray($value)) ? null : 'Liste invalide.',
            'json' => $this->validateJson($value),
            default => null,
        };
    }

    protected function validateNumber(array $definition, mixed $value, bool $integer): ?string
    {
        if (! is_numeric($value) || ($integer && (string) (int) $value !== (string) $value && ! is_int($value))) {
            if (! is_numeric($value)) {
                return 'Valeur numérique invalide.';
            }
            if ($integer && floor((float) $value) !== (float) $value) {
                return 'Valeur entière invalide.';
            }
        }
        $number = (float) $value;
        if (isset($definition['min']) && $number < (float) $definition['min']) {
            return 'Valeur inférieure au minimum autorisé ('.$definition['min'].').';
        }
        if (isset($definition['max']) && $number > (float) $definition['max']) {
            return 'Valeur supérieure au maximum autorisé ('.$definition['max'].').';
        }

        return null;
    }

    protected function validateString(array $definition, mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return 'Texte invalide.';
        }
        if (isset($definition['max_length']) && mb_strlen((string) $value) > (int) $definition['max_length']) {
            return 'Texte trop long (max '.$definition['max_length'].' caractères).';
        }

        return null;
    }

    protected function validateSelect(array $definition, mixed $value): ?string
    {
        $options = $definition['options'] ?? [];

        return (is_string($value) && array_key_exists($value, $options)) ? null : 'Valeur hors liste autorisée.';
    }

    protected function validateJson(mixed $value): ?string
    {
        if (is_array($value)) {
            return null;
        }
        if (! is_string($value)) {
            return 'JSON invalide.';
        }
        json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? null : 'JSON invalide.';
    }

    public function set(string $key, mixed $value): void
    {
        $this->setMany([$key => $value]);
    }

    /** Validate all values first, then rewrite each affected file once. */
    public function setMany(array $values): void
    {
        $errors = [];
        foreach ($values as $key => $value) {
            $error = $this->validateValue($key, $value);
            if ($error) {
                $errors[$key] = $error;
            }
        }
        if ($errors !== []) {
            throw new InvalidArgumentException(json_encode($errors, JSON_UNESCAPED_UNICODE));
        }

        $byFile = [];
        foreach ($values as $key => $value) {
            $definition = $this->definition($key);
            $byFile[$definition['file']][$key] = $this->cast($definition['type'], $value);
        }

        foreach ($byFile as $fileKey => $fileValues) {
            $data = $this->loadFile($fileKey);
            foreach ($fileValues as $key => $value) {
                $definition = $this->definition($key);
                $data['categories'][$definition['category']]['parameters'][$definition['param']]['value'] = $value;
            }
            $this->writeFile($fileKey, $data);
        }

        // Refresh in-memory config so the change applies immediately.
        foreach ($values as $key => $value) {
            $definition = $this->definition($key);
            Config::set("params.{$key}.value", $this->cast($definition['type'], $value));
        }
        $this->invalidateCaches(array_keys($values));
    }

    public function restoreDefault(string $key): void
    {
        $definition = $this->definition($key);
        if (! $definition) {
            throw new InvalidArgumentException("Paramètre inconnu : {$key}");
        }
        $this->set($key, $definition['default']);
    }

    public function restoreCategory(string $fileKey, string $categoryKey): int
    {
        $values = [];
        foreach ($this->definitions() as $key => $definition) {
            if ($definition['file'] === $fileKey && $definition['category'] === $categoryKey) {
                $values[$key] = $definition['default'];
            }
        }
        if ($values !== []) {
            $this->setMany($values);
        }

        return count($values);
    }

    public function restoreAll(): int
    {
        $values = [];
        foreach ($this->definitions() as $key => $definition) {
            $values[$key] = $definition['default'];
        }
        $this->setMany($values);

        return count($values);
    }

    public function export(): array
    {
        $export = [];
        foreach (array_keys($this->definitions()) as $key) {
            $export[$key] = $this->get($key);
        }

        return $export;
    }

    /** @return array{applied: int, errors: array<string,string>} */
    public function import(array $data): array
    {
        $errors = [];
        $values = [];
        foreach ($data as $key => $value) {
            if (! $this->has($key)) {
                $errors[$key] = 'Paramètre inconnu.';

                continue;
            }
            $error = $this->validateValue($key, $value);
            if ($error) {
                $errors[$key] = $error;
            } else {
                $values[$key] = $value;
            }
        }
        if ($errors === []) {
            $this->setMany($values);
        }

        return ['applied' => $errors === [] ? count($values) : 0, 'errors' => $errors];
    }

    protected function loadFile(string $fileKey): array
    {
        $path = $this->basePath."/{$fileKey}.php";
        if (! is_file($path)) {
            throw new RuntimeException("Fichier de paramètres introuvable : {$fileKey}");
        }
        $data = require $path;
        if (! is_array($data) || ! isset($data['categories'])) {
            throw new RuntimeException("Fichier de paramètres illisible : {$fileKey}");
        }

        return $data;
    }

    protected function writeFile(string $fileKey, array $data): void
    {
        $path = $this->basePath."/{$fileKey}.php";
        $this->backup($fileKey, $path);

        $content = "<?php\n\n// Fichier de paramètres généré par /console/params — ne pas éditer à la main pour des valeurs arbitraires.\n\nreturn ".var_export($data, true).";\n";
        $tmp = $path.'.tmp-'.bin2hex(random_bytes(4));
        if (File::put($tmp, $content) === false) {
            throw new RuntimeException("Impossible d'écrire {$path}");
        }
        if (! rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException("Impossible de remplacer {$path}");
        }
        // Remove opcache-stale copy when CLI/server opcache is present.
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($path, true);
        }
    }

    protected function backup(string $fileKey, string $path): void
    {
        if (! is_file($path)) {
            return;
        }
        $dir = storage_path('app/params-backups');
        File::ensureDirectoryExists($dir);
        File::copy($path, $dir."/{$fileKey}-".now()->format('YmdHis').'-'.substr(md5(uniqid('', true)), 0, 6).'.bak.php');

        $keep = max(1, $this->int('general.params.backup_keep', 10));
        $backups = glob($dir."/{$fileKey}-*.bak.php") ?: [];
        sort($backups);
        while (count($backups) > $keep) {
            @unlink(array_shift($backups));
        }
    }

    protected function invalidateCaches(array $changedKeys): void
    {
        Cache::forget('params.catalog');
        foreach ($changedKeys as $key) {
            if (str_starts_with($key, 'permissions.')) {
                // Role caches are rebuilt from the new TTL immediately.
                if (class_exists(Role::class)) {
                    Role::clearPermissionCache();
                }
            }
        }
        if (! app()->runningUnitTests()) {
            try {
                Artisan::call('config:clear');
            } catch (\Throwable) {
            }
        }
    }
}
