<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = ['company_name', 'phone', 'email', 'address', 'logo'];
}
