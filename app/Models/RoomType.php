<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RoomType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'description', 'base_rate', 'max_occupancy',
        'bed_configuration', 'amenities', 'image_path', 'is_active', 'sort_order',
    ];

    protected $attributes = ['is_active' => true, 'max_occupancy' => 2, 'sort_order' => 0];

    protected function casts(): array
    {
        return [
            'amenities' => 'array',
            'base_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (RoomType $type) {
            if (blank($type->slug)) {
                $type->slug = Str::slug($type->name);
            }
        });
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /** Public URL of the room-type photo (uploaded file, or site image slot fallback). */
    public function imageUrl(): string
    {
        if ($this->image_path && file_exists(public_path($this->image_path))) {
            return asset($this->image_path);
        }

        return \App\Support\SiteImages::url('room-'.$this->slug, 'room-deluxe-room');
    }

    /** CSS background value (with a safe fallback layer for placeholders). */
    public function imageCss(): string
    {
        if ($this->image_path && file_exists(public_path($this->image_path))) {
            return "url('".asset($this->image_path)."')";
        }
        $slot = 'room-'.$this->slug;

        return isset(\App\Support\SiteImages::SLOTS[$slot]) ? \App\Support\SiteImages::css($slot) : \App\Support\SiteImages::css('room-deluxe-room');
    }
}
