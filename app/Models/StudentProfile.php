<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StudentProfile extends Model {
 protected $table = 'student_profiles';
 protected $fillable = ['user_id', 'first', 'last', 'phone', 'address', 'school', 'course', 'year'];
}
