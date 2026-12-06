<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiNotification extends Model
{
    protected $fillable = ['type','severity','title','message','related_type','related_id','data','read_at','created_by'];
    protected function casts(): array { return ['data'=>'array','read_at'=>'datetime']; }
}
