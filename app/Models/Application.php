<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Application extends Model {
 protected $table = 'applications';
 protected $fillable = ['user_id', 'program_id', 'academic_year', 'school', 'course', 'level', 'remarks', 'status', 'review_remarks'];
}
