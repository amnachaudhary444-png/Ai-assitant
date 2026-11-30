<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    /** Keys whose values are stored encrypted. */
    private const ENCRYPTED = ['anthropic_api_key'];

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();
        if (! $row || $row->value === null || $row->value === '') {
            return $default;
        }

        return in_array($key, self::ENCRYPTED, true) ? Crypt::decryptString($row->value) : $row->value;
    }

    public static function put(string $key, ?string $value): void
    {
        if ($value !== null && $value !== '' && in_array($key, self::ENCRYPTED, true)) {
            $value = Crypt::encryptString($value);
        }
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
