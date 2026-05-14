<?php

namespace App\Models;

use App\Enums\CompanyInfoCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyInfo extends Model
{
    use HasFactory;

    protected $table = 'company_info';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'category'];

    protected function casts(): array
    {
        return [
            'category'   => CompanyInfoCategory::class,
            'updated_at' => 'datetime',
        ];
    }

    public $timestamps = false;
    const UPDATED_AT = 'updated_at';
}
