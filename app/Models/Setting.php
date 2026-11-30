<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property array<int,int> $report_offsets
 * @property array<int,int> $hearing_offsets
 * @property string $preferred_time
 * @property string $quiet_start
 * @property string $quiet_end
 * @property bool $email_enabled
 * @property string|null $verified_destination
 * @property int $snooze_hours
 */
#[Fillable(['user_id', 'preferred_time', 'report_offsets', 'hearing_offsets', 'quiet_start', 'quiet_end', 'email_enabled', 'verified_destination', 'snooze_hours'])]
class Setting extends Model
{
    public static function forUser(User $user): self
    {
        return self::firstOrCreate(['user_id' => $user->id], ['report_offsets' => [14, 7, 3, 1], 'hearing_offsets' => [7, 3, 1], 'preferred_time' => '08:00', 'quiet_start' => '20:00', 'quiet_end' => '07:00', 'email_enabled' => false, 'snooze_hours' => 24]);
    }

    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $table = 'settings';

    /** @return array<string,string> */
    protected function casts(): array
    {
        return [
            'report_offsets' => 'array',
            'hearing_offsets' => 'array',
            'email_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
