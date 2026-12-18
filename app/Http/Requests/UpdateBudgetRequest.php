<?php

namespace App\Http\Requests;

class UpdateBudgetRequest extends StoreBudgetRequest
{
    // Inherits validation rules with route-model ignore on unique category/period.
}
