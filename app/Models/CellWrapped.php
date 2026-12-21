<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CellWrapped extends Model
{
    protected $table = 'cell_wrapped';
    protected $guarded = [];
    protected $hidden = ['upload_key', 'claim_url'];
    protected function casts(): array
    {
        return ['upload_key' => 'encrypted', 'claim_url' => 'encrypted', 'enabled' => 'boolean', 'next_upload_at' => 'datetime', 'last_upload_at' => 'datetime'];
    }
}
