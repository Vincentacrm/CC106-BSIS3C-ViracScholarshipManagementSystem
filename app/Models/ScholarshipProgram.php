<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ScholarshipProgram extends Model {
 protected $table = 'scholarship_programs';
 protected $fillable = ['name', 'description', 'status'];
}
