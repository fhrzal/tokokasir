<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashierSessionEvent extends Model
{
    public const UPDATED_AT = null;

    public const LOGIN = 'login';

    public const LOGOUT = 'logout';

    protected $fillable = ['user_id', 'shift_id', 'action'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function actionLabel(): string
    {
        if ($this->action === self::LOGOUT) {
            return 'Keluar';
        }

        return $this->shift_id === null ? 'Masuk' : 'Masuk kembali';
    }
}
