<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Assessment extends Model {
 protected $table = 'assessments';
 protected $fillable = ['application_id', 'user_id', 'findings', 'recommendation', 'remarks'];
}
