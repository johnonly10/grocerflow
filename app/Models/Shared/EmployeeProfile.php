<?php

namespace App\Models\Shared;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'employee_number', 'job_title', 'hire_date', 'status'])]
class EmployeeProfile extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['hire_date' => 'date', 'status' => 'boolean'];
    }
}
