<?php
namespace App\Http\Controllers;
use App\Models\{StudentProfile,ScholarshipProgram,Application,Document,Assessment,Beneficiary,ActivityLog,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash,Storage,DB};
use Illuminate\Validation\Rule;
class ScholarshipController extends Controller {
 private const ADMIN='System Administrator';
 private const STAFF='Scholarship Staff';
 private const STUDENT='Student Applicant';
 private const EVAL='Evaluator';
 private const OFFICIAL='Municipal Official';
 private function allowed($module,$write=false) {
  $roles=match($module){
   'programs'=> $write?[self::ADMIN,self::STAFF]:[self::ADMIN,self::STAFF,self::STUDENT],
   'applications'=> $write?[self::ADMIN,self::STAFF,self::STUDENT]:[self::ADMIN,self::STAFF,self::STUDENT,self::EVAL],
   'profile'=>[self::STUDENT], 'review'=>[self::ADMIN,self::STAFF], 'assessments'=>[self::ADMIN,self::EVAL],
   'beneficiaries'=> $write?[self::ADMIN,self::STAFF]:[self::ADMIN,self::STAFF,self::OFFICIAL],
   'users','logs'=>[self::ADMIN], 'reports'=>[self::ADMIN,self::STAFF,self::OFFICIAL], default=>[]};
  abort_unless(in_array(auth()->user()->role,$roles,true),403);
 }
 private function apps(){return Application::query()->when(auth()->user()->role===self::STUDENT,fn($q)=>$q->where('user_id',auth()->id()));}
 private function log($action,$detail){ActivityLog::create(['user_id'=>auth()->id(),'action'=>$action,'detail'=>$detail]);}
 private function config($module){return match($module){
  'programs'=>[ScholarshipProgram::class,['name'=>'Program name','description'=>'Description','status'=>'Status']],
  'applications'=>[Application::class,['program_id'=>'Scholarship program','academic_year'=>'Academic year','school'=>'School','course'=>'Course','level'=>'Year level','remarks'=>'Remarks']],
  'assessments'=>[Assessment::class,['application_id'=>'Application','findings'=>'Findings','recommendation'=>'Recommendation','remarks'=>'Remarks']],
  'beneficiaries'=>[Beneficiary::class,['application_id'=>'Approved application','status'=>'Status']],
  'users'=>[User::class,['name'=>'Full name','email'=>'Email','role'=>'Role','password'=>'Password']],
  default=>abort(404)};}
 private function options(){return ['program_id'=>ScholarshipProgram::orderBy('name')->pluck('name','id')->all(),'application_id'=>$this->apps()->get()->mapWithKeys(fn($a)=>[$a->id=>'VSMS-'.$a->id.' — '.(User::find($a->user_id)?->name??'')])->all(),'role'=>array_combine($r=[self::ADMIN,self::STAFF,self::STUDENT,self::EVAL,self::OFFICIAL],$r),'recommendation'=>array_combine($r=['For further evaluation','Ready for forwarding','Additional information required','Refer to responsible agency'],$r)];}
 public function index(Request $r,$module='dashboard'){
  $role=auth()->user()->role; $data=['module'=>$module,'rows'=>collect(),'fields'=>[],'options'=>[],'editing'=>null,'canWrite'=>false];
  if($module==='dashboard') { $a=in_array($role,[self::ADMIN,self::STAFF,self::STUDENT,self::EVAL])?$this->apps():Application::query()->whereRaw('1=0'); $data['stats']=['Applications'=>(clone $a)->count(),'Under review'=>(clone $a)->where('status','Under Document Review')->count(),'Incomplete'=>(clone $a)->whereIn('status',['Incomplete Requirements','For Correction'])->count(),'Beneficiaries'=>in_array($role,[self::ADMIN,self::STAFF,self::OFFICIAL])?Beneficiary::count():($role===self::STUDENT?Beneficiary::whereIn('application_id',$this->apps()->select('id'))->count():0)]; return view('scholarship',$data); }
  $this->allowed($module);
  if($module==='profile'){$data['editing']=StudentProfile::firstOrNew(['user_id'=>auth()->id()]);return view('scholarship',$data);}
  if($module==='logs'){$data['rows']=ActivityLog::latest()->paginate(20);return view('scholarship',$data);}
  if($module==='reports'){$data['rows']=ScholarshipProgram::all()->map(fn($p)=>['name'=>$p->name,'applications'=>Application::where('program_id',$p->id)->count(),'beneficiaries'=>Beneficiary::whereIn('application_id',Application::where('program_id',$p->id)->select('id'))->count()]);return view('scholarship',$data);}
  if($module==='review'){$data['rows']=$this->apps()->latest()->paginate(20);$data['options']=$this->options();return view('scholarship',$data);}
  [$model,$fields]=$this->config($module);$data['fields']=$fields;$data['options']=$this->options();
  $q=$module==='applications'?$this->apps():$model::query();$data['rows']=(clone $q)->latest()->paginate(20);
  $data['canWrite']=match($module){'applications'=>$role===self::STUDENT||$role===self::ADMIN,'beneficiaries'=>$role!==self::OFFICIAL,default=>true};
  if($module==='programs')$data['options']['status']=['Active'=>'Active','Inactive'=>'Inactive'];
  if($module==='beneficiaries'){$data['options']['status']=['Active'=>'Active','Previous'=>'Previous','Inactive'=>'Inactive'];$data['options']['application_id']=array_intersect_key($data['options']['application_id'],array_flip(Application::where('status','Approved')->pluck('id')->all()));}
  if($r->filled('edit')){abort_unless($data['canWrite'],403);$data['editing']=$q->findOrFail($r->integer('edit'));if($module==='assessments'&&$role===self::EVAL)abort_unless($data['editing']->user_id===auth()->id(),403);if($module==='applications'&&$role===self::STUDENT)abort_unless(in_array($data['editing']->status,['Submitted','For Correction','Incomplete Requirements']),403);}
  return view('scholarship',$data);
 }
 public function save(Request $r,$module,$id=null){
  $this->allowed($module,true);$role=auth()->user()->role;
  if($module==='profile'){$d=$r->validate(['first'=>'required|string|max:100','last'=>'required|string|max:100','phone'=>'nullable|string|max:30','address'=>'nullable|string|max:1000','school'=>'nullable|string|max:255','course'=>'nullable|string|max:255','year'=>'nullable|string|max:100']);StudentProfile::updateOrCreate(['user_id'=>auth()->id()],$d);return back()->with('success','Profile saved.');}
  if($module==='review'){$a=$this->apps()->findOrFail($id);$d=$r->validate(['status'=>['required',Rule::in(['Under Document Review','Incomplete Requirements','For Correction','Complete for Forwarding','Forwarded to Agency','Approved','Not Approved'])],'review_remarks'=>'required|string|max:1000']);abort_if($d['status']!=='Approved'&&Beneficiary::where('application_id',$a->id)->exists(),422,'Remove the beneficiary record before changing the verified outcome.');$a->update($d);$this->log('Review updated','VSMS-'.$a->id);return back()->with('success','Review saved.');}
  [$model]=$this->config($module);$obj=$id?($module==='applications'?$this->apps():$model::query())->findOrFail($id):new $model;
  if($module==='applications'){abort_unless($role===self::STUDENT||($role===self::ADMIN&&$id),403);if($id&&$role===self::STUDENT)abort_unless(in_array($obj->status,['Submitted','For Correction','Incomplete Requirements']),403);}
  $rules=match($module){
   'programs'=>['name'=>['required','string','max:255',Rule::unique('scholarship_programs')->ignore($id)],'description'=>'nullable|string|max:1000','status'=>'required|in:Active,Inactive'],
   'applications'=>['program_id'=>'required|exists:scholarship_programs,id','academic_year'=>'required|string|max:30','school'=>'required|string|max:255','course'=>'required|string|max:255','level'=>'required|string|max:100','remarks'=>'nullable|string|max:1000','documents'=>'nullable|array|max:5','documents.*'=>'file|mimes:pdf,jpg,jpeg,png|max:5120'],
   'assessments'=>['application_id'=>'required|exists:applications,id','findings'=>'required|string|max:10000','recommendation'=>'required|in:For further evaluation,Ready for forwarding,Additional information required,Refer to responsible agency','remarks'=>'nullable|string|max:1000'],
   'beneficiaries'=>['application_id'=>['required',Rule::exists('applications','id')->where('status','Approved'),Rule::unique('beneficiaries')->ignore($id)],'status'=>'required|in:Active,Previous,Inactive'],
   'users'=>['name'=>'required|string|max:255','email'=>['required','email','max:255',Rule::unique('users')->ignore($id)],'role'=>'required|in:System Administrator,Scholarship Staff,Student Applicant,Evaluator,Municipal Official','password'=>($id?'nullable':'required').'|string|min:8|max:255']};
  $d=$r->validate($rules);if($module==='applications'){unset($d['documents']);if(!$id){abort_unless(ScholarshipProgram::whereKey($d['program_id'])->where('status','Active')->exists(),422);$d['user_id']=auth()->id();$d['status']='Submitted';}elseif($role===self::STUDENT){$d['status']='Submitted';}}
  if($module==='assessments'){if($id&&$role===self::EVAL)abort_unless($obj->user_id===auth()->id(),403);if(!$id)$d['user_id']=auth()->id();}
  if($module==='users'){if($id==auth()->id())abort_unless($d['role']===self::ADMIN,403);if(empty($d['password']))unset($d['password']);else $d['password']=Hash::make($d['password']);}
  $obj->forceFill($d)->save();
  if($module==='applications')foreach($r->file('documents',[]) as $file){$path=$file->store('scholarship-documents','local');Document::create(['application_id'=>$obj->id,'name'=>mb_substr($file->getClientOriginalName(),0,255),'path'=>$path]);}
  $this->log($id?'Record updated':'Record created',$module.' #'.$obj->id);return redirect()->route('module',['module'=>$module])->with('success','Record saved.');
 }
 public function destroy($module,$id){$this->allowed($module,true);[$model]=$this->config($module);$obj=($module==='applications'?$this->apps():$model::query())->findOrFail($id);$role=auth()->user()->role;
  if($module==='applications')abort_unless($role===self::ADMIN||($role===self::STUDENT&&$obj->status==='Submitted'),403);
  if($module==='assessments'&&$role===self::EVAL)abort_unless($obj->user_id===auth()->id(),403);
  if($module==='users')abort_if($id==auth()->id(),403);
  try{$obj->delete();}catch(\Illuminate\Database\QueryException $e){return back()->withErrors(['record'=>'Cannot delete a record that has related records. Remove dependent records first.']);}
  $this->log('Record deleted',$module.' #'.$id);return back()->with('success','Record deleted.');}
 public function download($id){$d=Document::findOrFail($id);$this->allowed('applications');abort_unless($this->apps()->whereKey($d->application_id)->exists(),403);return Storage::disk('local')->download($d->path,$d->name);}
 public function deleteDocument($id){$d=Document::findOrFail($id);$a=$this->apps()->findOrFail($d->application_id);abort_unless(auth()->user()->role===self::ADMIN||(auth()->user()->role===self::STUDENT&&in_array($a->status,['Submitted','For Correction','Incomplete Requirements'])),403);Storage::disk('local')->delete($d->path);$d->delete();return back()->with('success','Document removed.');}
}
