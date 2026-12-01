<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'meta_title',
        'meta_description',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function featuredImageUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! $this->featured_image) {
                    return asset('images/blog/default.jpg');
                }

                if (str_starts_with($this->featured_image, 'http://') || str_starts_with($this->featured_image, 'https://')) {
                    return $this->featured_image;
                }

                if (file_exists(public_path($this->featured_image))) {
                    return asset($this->featured_image);
                }

                $basename = basename($this->featured_image);
                if (file_exists(public_path('img/blog/' . $basename))) {
                    return asset('img/blog/' . $basename);
                }

                return asset('img/blog/' . $this->featured_image);
            }
        );
    }
}
