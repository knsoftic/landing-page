<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Things an admin can change in the panel. Values are encrypted, because some are passwords. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'encrypted:array'];

    /** @return array<string, mixed> */
    public static function read(string $key): array
    {
        return self::find($key)?->value ?? [];
    }
}
