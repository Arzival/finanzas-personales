<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'kind', 'icon', 'color', 'keywords', 'archived', 'position'];

    protected $casts = ['keywords' => 'array', 'archived' => 'boolean'];
}
