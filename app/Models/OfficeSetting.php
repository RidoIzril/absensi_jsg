<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OfficeSetting extends Model
{
    protected $fillable = ['name','latitude','longitude','radius_meters'];
}
