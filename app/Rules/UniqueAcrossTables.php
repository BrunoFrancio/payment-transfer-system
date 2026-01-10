<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Validation\Rule as ValidationRule;

class UniqueAcrossTables implements Rule
{
    private array $tables;
    private ?string $column;
    private ?array $wheres;

    public function __construct(array $tables, ?string $column = null, ?array $wheres = null)
    {
        $this->tables = $tables;
        $this->column = $column;
        $this->wheres = $wheres;
    }

    public function passes($attribute, $value): bool
    {
        foreach ($this->tables as $table) {
            $query = \Illuminate\Support\Facades\DB::table($table)
                ->where($this->column ?? $attribute, $value);
            
            if ($this->wheres) {
                foreach ($this->wheres as $whereColumn => $whereValue) {
                    $query = $query->where($whereColumn, $whereValue);
                }
            }
            
            if ($query->exists()) {
                return false;
            }
        }
        
        return true;
    }

    public function message(): string
    {
        return 'O :attribute já está em uso.';
    }
}
