<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $columns = ['settings' => ['seo_title'], 'media' => ['alt'], 'educations' => ['period', 'achievements'], 'certifications' => ['title'], 'projects' => ['role']];
        foreach ($columns as $table => $fields) {
            foreach (DB::table($table)->select(['id', ...$fields])->get() as $row) {
                foreach ($fields as $field) {
                    if (is_string($row->$field)) {
                        $value = str_replace([' ? ', 'client?s'], [' — ', 'client’s'], $row->$field);
                        if ($value !== $row->$field) {
                            DB::table($table)->where('id', $row->id)->update([$field => $value]);
                        }
                    }
                }
            }
        }
    }

    public function down(): void {}
};
