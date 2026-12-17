<?php
declare(strict_types=1);

namespace Core\Validation;

use Core\Database\Database;
use RuntimeException;

class Validator
{
    /** @var array<string, callable> */
    private static array $customRules = [];

    /** Rules که حتی برای فیلد خالی هم اجرا می‌شن */
    private const IMPLICIT_RULES = [
        'required', 'required_if', 'required_unless', 'required_with', 'filled', 'present',
    ];

    /** @var array<string, array{rule:string, params:array}> */
    private array $parsed = [];

    /** @var array<string, array<string>> */
    private array $errors = [];

    private array $validated = [];

    public function __construct(
        private array $data,
        private array $rules,
        private array $messages = [],
        private array $attributes = []
    ) {
        $this->parseRules();
        $this->run();
    }

    // ═══════════════════════════════════════════
    // Public API
    // ═══════════════════════════════════════════

    public function fails(): bool { return !empty($this->errors); }
    public function passes(): bool { return empty($this->errors); }

    public function errors(): array { return $this->errors; }

    public function firstError(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    /** فیلدهایی که validate شدن */
    public function validated(): array
    {
        return $this->validated;
    }

    // ═══════════════════════════════════════════
    // Custom Rules
    // ═══════════════════════════════════════════

    public static function extend(string $name, callable $callback): void
    {
        self::$customRules[$name] = $callback;
    }

    public static function resetCustomRules(): void
    {
        self::$customRules = [];
    }

    // ═══════════════════════════════════════════
    // Internals — Parse
    // ═══════════════════════════════════════════

    private function parseRules(): void
    {
        foreach ($this->rules as $field => $rules) {
            $list = is_string($rules) ? explode('|', $rules) : (array) $rules;

            foreach ($list as $rule) {
                if ($rule === '') continue;

                if (is_string($rule)) {
                    $parts = explode(':', $rule, 2);
                    $name  = $parts[0];
                    $params = isset($parts[1]) ? explode(',', $parts[1]) : [];
                } else {
                    throw new RuntimeException("Invalid rule format for {$field}.");
                }

                $this->parsed[$field][] = ['rule' => $name, 'params' => $params];
            }
        }
    }

    // ═══════════════════════════════════════════
    // Internals — Run
    // ═══════════════════════════════════════════

    private function run(): void
    {
        foreach ($this->parsed as $field => $rules) {
            $this->validateField($field, $rules);
        }
    }

    private function validateField(string $field, array $rules): void
    {
        $value      = $this->getValue($field);
        $isPresent  = $this->hasField($field);
        $isNullable = $this->hasRule($rules, 'nullable');
        $hasSometimes = $this->hasRule($rules, 'sometimes');

        // ─── sometimes: skip اگه فیلد نبود ───
        if ($hasSometimes && !$isPresent) return;

        $isEmpty = $this->isEmpty($value, $field);

        // ─── nullable: اگه null/خالی skip ───
        if ($isNullable && $isEmpty) {
            $this->validated[$field] = null;
            return;
        }

        // ─── required check ───
        $requiredRule = $this->findRule($rules, 'required');
        if ($requiredRule !== null) {
            if ($isEmpty) {
                $this->addError($field, 'required');
                return;
            }
        } elseif ($isEmpty) {
            // فیلد خالیه و required نداره
            // فقط implicit ruleها اجرا می‌شن
            foreach ($rules as $r) {
                if ($r['rule'] === 'nullable') continue;
                if (!in_array($r['rule'], self::IMPLICIT_RULES, true)) continue;
                $this->applyRule($field, $value, $r);
            }
            return;
        }

        // ─── اجرای همه ruleها ───
        foreach ($rules as $r) {
            if ($r['rule'] === 'required') continue;   // قبلاً چک شد
            if ($r['rule'] === 'nullable') continue;
            if ($r['rule'] === 'sometimes') continue;

            $this->applyRule($field, $value, $r);
        }

        // اگه خطایی برای این فیلد نبود، validate شده
        if (!isset($this->errors[$field])) {
            $this->validated[$field] = $value;
        }
    }

    private function applyRule(string $field, mixed $value, array $r): void
    {
        ['rule' => $rule, 'params' => $params] = $r;

        // فایل: value رو تبدیل کن
        if (in_array($rule, ['file', 'image', 'mimes', 'max', 'min'], true)
            && !$value instanceof UploadedFile
            && is_array($value)
            && isset($value['tmp_name'])) {
            $value = new UploadedFile($value);
        }

        $method = 'validate' . str_replace('_', '', ucwords($rule, '_'));

        // custom rule?
        if (isset(self::$customRules[$rule])) {
            $ok = (self::$customRules[$rule])($field, $value, $params);
            if (!$ok) $this->addError($field, $rule, $params);
            return;
        }

        if (!method_exists($this, $method)) {
            throw new RuntimeException("Rule [{$rule}] not supported.");
        }

        $ok = $this->$method($field, $value, $params);

        if (!$ok) {
            $this->addError($field, $rule, $params);
        }
    }

    // ═══════════════════════════════════════════
    // Built-in Rules
    // ═══════════════════════════════════════════

    protected function validateRequired(string $f, mixed $v, array $p): bool
    {
        return !$this->isEmpty($v, $f);
    }

    protected function validateNullable(string $f, mixed $v, array $p): bool { return true; }
    protected function validateSometimes(string $f, mixed $v, array $p): bool { return true; }
    protected function validateFilled(string $f, mixed $v, array $p): bool { return !$this->isEmpty($v, $f); }
    protected function validatePresent(string $f, mixed $v, array $p): bool { return $this->hasField($f); }

    protected function validateRequiredIf(string $f, mixed $v, array $p): bool
    {
        $other = $p[0] ?? '';
        $expected = array_slice($p, 1);
        $otherValue = $this->getValue($other);

        if (!in_array((string) $otherValue, $expected, true)) return true;   // شرط برقرار نیست
        return !$this->isEmpty($v, $f);
    }

    protected function validateRequiredUnless(string $f, mixed $v, array $p): bool
    {
        $other = $p[0] ?? '';
        $expected = array_slice($p, 1);
        $otherValue = $this->getValue($other);

        if (in_array((string) $otherValue, $expected, true)) return true;
        return !$this->isEmpty($v, $f);
    }

    protected function validateString(string $f, mixed $v, array $p): bool
    {
        return is_string($v);
    }

    protected function validateInteger(string $f, mixed $v, array $p): bool
    {
        return filter_var($v, FILTER_VALIDATE_INT) !== false;
    }

    protected function validateNumeric(string $f, mixed $v, array $p): bool
    {
        return is_numeric($v);
    }

    protected function validateBoolean(string $f, mixed $v, array $p): bool
    {
        return in_array($v, [true, false, 1, 0, '1', '0', 'true', 'false', 'yes', 'no', 'on', 'off'], true);
    }

    protected function validateArray(string $f, mixed $v, array $p): bool
    {
        return is_array($v);
    }

    protected function validateEmail(string $f, mixed $v, array $p): bool
    {
        return filter_var((string) $v, FILTER_VALIDATE_EMAIL) !== false;
    }

    protected function validateUrl(string $f, mixed $v, array $p): bool
    {
        return filter_var((string) $v, FILTER_VALIDATE_URL) !== false;
    }

    protected function validateMin(string $f, mixed $v, array $p): bool
    {
        $min = (float) ($p[0] ?? 0);

        if ($v instanceof UploadedFile) return $v->getSizeInKb() >= $min;
        if (is_array($v))  return count($v) >= $min;
        if (is_numeric($v)) return (float) $v >= $min;

        return mb_strlen((string) $v) >= $min;
    }

    protected function validateMax(string $f, mixed $v, array $p): bool
    {
        $max = (float) ($p[0] ?? 0);

        if ($v instanceof UploadedFile) return $v->getSizeInKb() <= $max;
        if (is_array($v))  return count($v) <= $max;
        if (is_numeric($v)) return (float) $v <= $max;

        return mb_strlen((string) $v) <= $max;
    }

    protected function validateIn(string $f, mixed $v, array $p): bool
    {
        return in_array((string) $v, $p, true);
    }

    protected function validateNotIn(string $f, mixed $v, array $p): bool
    {
        return !in_array((string) $v, $p, true);
    }

    protected function validateSame(string $f, mixed $v, array $p): bool
    {
        $other = $p[0] ?? '';
        return (string) $v === (string) $this->getValue($other);
    }

    protected function validateDifferent(string $f, mixed $v, array $p): bool
    {
        $other = $p[0] ?? '';
        return (string) $v !== (string) $this->getValue($other);
    }

    protected function validateConfirmed(string $f, mixed $v, array $p): bool
    {
        $other = $f . '_confirmation';
        return (string) $v === (string) $this->getValue($other);
    }

    protected function validateDate(string $f, mixed $v, array $p): bool
    {
        if ($v === null || $v === '') return false;
        return strtotime((string) $v) !== false;
    }

    protected function validateUnique(string $f, mixed $v, array $p): bool
    {
        $table    = $p[0] ?? '';
        $column   = $p[1] ?? $f;
        $exceptId = $p[2] ?? null;
        $idColumn = $p[3] ?? 'id';

        $query = Database::getInstance()->table($table)->where($column, $v);

        if ($exceptId !== null) {
            $query->where($idColumn, '!=', $exceptId);
        }

        return $query->count() === 0;
    }

    protected function validateExists(string $f, mixed $v, array $p): bool
    {
        $table  = $p[0] ?? '';
        $column = $p[1] ?? 'id';

        return Database::getInstance()
            ->table($table)
            ->where($column, $v)
            ->exists();
    }

    // ─── File rules ───
    protected function validateFile(string $f, mixed $v, array $p): bool
    {
        return $v instanceof UploadedFile && $v->isValid();
    }

    protected function validateImage(string $f, mixed $v, array $p): bool
    {
        return $v instanceof UploadedFile && $v->isValid() && $v->isImage();
    }

    protected function validateMimes(string $f, mixed $v, array $p): bool
    {
        if (!$v instanceof UploadedFile) return false;

        $ext = $v->getExtension();
        foreach ($p as $allowed) {
            if (strtolower($allowed) === $ext) return true;
        }
        return false;
    }

    protected function validateMimeTypes(string $f, mixed $v, array $p): bool
    {
        if (!$v instanceof UploadedFile) return false;
        return in_array($v->getMimeType(), $p, true);
    }

    // ═══════════════════════════════════════════
    // Internals — Helpers
    // ═══════════════════════════════════════════

    private function getValue(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    private function hasField(string $field): bool
    {
        return array_key_exists($field, $this->data);
    }

    private function isEmpty(mixed $value, string $field): bool
    {
        if ($value === null) return true;
        if (is_string($value) && trim($value) === '') return true;
        if (is_array($value) && empty($value)) return true;

        // فایل: اگه error = NO_FILE بود، خالیه
        if (is_array($value) && isset($value['error'])) {
            return (int) $value['error'] === UPLOAD_ERR_NO_FILE;
        }

        if ($value instanceof UploadedFile) {
            return $value->getError() === UPLOAD_ERR_NO_FILE;
        }

        return false;
    }

    private function hasRule(array $rules, string $name): bool
    {
        foreach ($rules as $r) {
            if ($r['rule'] === $name) return true;
        }
        return false;
    }

    private function findRule(array $rules, string $name): ?array
    {
        foreach ($rules as $r) {
            if ($r['rule'] === $name) return $r;
        }
        return null;
    }

    // ═══════════════════════════════════════════
    // Errors
    // ═══════════════════════════════════════════

    private function addError(string $field, string $rule, array $params = []): void
    {
        $message = $this->buildMessage($field, $rule, $params);
        $this->errors[$field][] = $message;
    }

    private function buildMessage(string $field, string $rule, array $params): string
    {
        $key      = "{$field}.{$rule}";
        $fallback = $rule;

        // اگه پیام مخصوص فیلد+rule داشتیم
        $template = $this->messages[$key]
                 ?? $this->messages[$rule]
                 ?? $this->defaultMessage($rule);

        $attribute = $this->attributes[$field] ?? str_replace('_', ' ', $field);

        $replace = [
            ':attribute' => $attribute,
            ':field'     => $field,
        ];

        // پارامترهای خاص
        if ($rule === 'min' || $rule === 'max') {
            $replace[':min'] = (string) ($params[0] ?? '');
            $replace[':max'] = (string) ($params[0] ?? '');
        }

        if ($rule === 'in' || $rule === 'not_in' || $rule === 'mimes' || $rule === 'mimetypes') {
            $replace[':values'] = implode(', ', $params);
        }

        if ($rule === 'same' || $rule === 'different') {
            $otherKey = $params[0] ?? '';
            $replace[':other'] = $this->attributes[$otherKey] ?? str_replace('_', ' ', $otherKey);
        }

        return strtr($template, $replace);
    }

    private function defaultMessage(string $rule): string
    {
        return match ($rule) {
            'required'   => ':attribute الزامی است',
            'string'     => ':attribute باید متن باشد',
            'integer'    => ':attribute باید عدد صحیح باشد',
            'numeric'    => ':attribute باید عدد باشد',
            'boolean'    => ':attribute باید بله یا خیر باشد',
            'array'      => ':attribute باید آرایه باشد',
            'email'      => ':attribute باید ایمیل معتبر باشد',
            'url'        => ':attribute باید لینک معتبر باشد',
            'min'        => ':attribute خیلی کوتاه/کوچک است',
            'max'        => ':attribute خیلی بلند/بزرگ است',
            'in'         => ':attribute انتخاب‌شده نامعتبر است',
            'not_in'     => ':attribute انتخاب‌شده نامعتبر است',
            'unique'     => ':attribute قبلاً ثبت شده است',
            'exists'     => ':attribute انتخاب‌شده وجود ندارد',
            'date'       => ':attribute باید تاریخ معتبر باشد',
            'same'       => ':attribute با :other مطابقت ندارد',
            'different'  => ':attribute باید با :other متفاوت باشد',
            'confirmed'  => ':attribute با تکرار آن مطابقت ندارد',
            'file'       => ':attribute باید یک فایل باشد',
            'image'      => ':attribute باید یک تصویر باشد',
            'mimes'      => ':attribute باید از نوع :values باشد',
            'mimetypes'  => ':attribute باید از نوع :values باشد',
            'required_if'    => ':attribute الزامی است',
            'required_unless'=> ':attribute الزامی است',
            'filled'     => ':attribute نباید خالی باشد',
            default      => ':attribute نامعتبر است',
        };
    }
}