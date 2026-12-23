<?php

namespace App\Http\Controllers\Admin\Modules\TutorManagement;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\TutorApplicationFormsModel;
use App\Models\TutorWWCCModel;
use App\Models\TutorshipPlan;
use App\Models\ExpToSubject;
use App\Models\Subject;
use App\Models\Grade;
use App\Models\FieldOfStudy;
use App\Models\MyAvailability;
use Carbon\Carbon;
use App\Models\TutorRecognision;
use App\Models\University;
use App\Models\TutorExperience;
use App\Models\TutorAcademic;
use App\Models\State;
use App\Models\LangToTutor;
use App\Models\Language;
use App\Models\TutorToRef;
use App\Models\TimezoneLists;
use App\Models\Branch;
use App\Models\Nationality;
// use Illuminate\Support\Facades\Validator;
use Mail;
use App\Mail\AdminApproveMail;
use Validator;
use App\Models\AcademicProgram;
use App\Models\TutorEnquiry;
use App\Models\TutorSkillsCapability;
use Illuminate\Support\Facades\DB;

class TutorManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin.auth:admin');
    }
    public function updateTutorAvatar(Request $request){
        try{
            $profile_pic = @$request->data['profile_pic'];
            $id = @$request->data['id'];
            User::where(['id'=>$id])->update(['profile_pic'=>$profile_pic]);
            $data['message'] = 'Your avatar is uploaded successfully!';
            return response()->json($data,200);
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            $data['message'] = 'avatar is not uploaded!'.$e->getMessage();
            return response()->json($data,200);
        }
    }
    public function viewTutorPersonalInfo($id,Request $request){
        try{
            $data['user'] = User::with(['getTimezone','getState'])->where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['tutor_to_ref']=TutorToRef::where('tutor_id',$id)->first();
            $data['state']=State::orderBy('id','asc')->get();
            $data['lan']=Language::orderBy('id')->get();
            $data['tutor_to_lan']=LangToTutor::with('languageName')->where('tutor_id',$id)->get();
            $data['total_lan']=LangToTutor::where('tutor_id',$id)->count();
            $data['states'] = State::get();
                $data['branch'] = Branch::select('branch_name')
                ->whereIn('branches.id', function ($q) use ($id) {
                    $q->select('branch_id')
                        ->from('tutorship_plan')
                        ->where('teacher_id', $id)
                        ->where('status', 'A');
                })
                ->orderBy('branch_name', 'asc')
                ->pluck('branch_name')
                ->unique()
                ->implode(', ');
    
                $data['availability'] = $data['user']->getMyAvailability()
                    ->where('status', 'A')
                    ->exists() ? 'Yes' : 'No';

                if(@$data['user']){
                    return view('admin.modules.tutor_management.view_tutor_personal_info')->with($data);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }

        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
     
public function viewTutorPublicProfile($id, Request $request)
{
    try {

        $data['user'] = User::with([
            'getTimezone',
            'getState'
        ])->where('id', $id)->first();

        if (!$data['user']) {

            session()->flash(
                "error",
                "Tutor is not found associated with id : " . $id
            );

            return redirect()->back();
        }

        $data['branch'] = Branch::select('branch_name')
            ->whereIn('branches.id', function ($q) use ($id) {

                $q->select('branch_id')
                    ->from('tutorship_plan')
                    ->where('teacher_id', $id)
                    ->where('status', 'A');

            })
            ->orderBy('branch_name', 'asc')
            ->pluck('branch_name')
            ->unique()
            ->implode(', ');

        $data['availability'] = $data['user']
            ->getMyAvailability()
            ->where('status', 'A')
            ->exists() ? 'Yes' : 'No';

        $record = TutorSkillsCapability::where('tutor_id', $id)->first();

        $data['skill_tag'] = $record->skills ?? '';
        $data['teaching_philosophy'] = $record->teaching_philosophy ?? '';

        $data['capability_statement'] = $record->capabilities ?? '';
        $data['video_url'] = $record->video_url ?? '';

        return view(
            'admin.modules.tutor_management.view_tutor_public_profile'
        )->with($data);

    } catch (\Exception $e) {

        \Log::error(
            'Public Profile Error: ' . $e->getMessage()
        );

        session()->flash("error", $e->getMessage());

        return redirect()->back();
    }
}
 public function viewTutorOverView($id, Request $request){
   try{
        $data['user'] = User::with(['getTimezone','getState'])->where('id',$id)->first();

        if(!@$data['user']){
            session()->flash("error","Tutor is not found associated with id : ".$id);
            return redirect()->back();
        }

        $data['branch'] = Branch::select('branch_name')
            ->whereIn('branches.id', function ($q) use ($id) {
                $q->select('branch_id')
                    ->from('tutorship_plan')
                    ->where('teacher_id', $id)
                    ->where('status', 'A');
            })
            ->orderBy('branch_name', 'asc')
            ->pluck('branch_name')
            ->unique()
            ->implode(', ');

        $plans = TutorshipPlan::with(['getGrade', 'getSubject'])
            ->where('teacher_id', $id)
            ->where('status', 'A')
            ->get();

        $data['subjects'] = $plans->pluck('getSubject.subject')->filter()->unique()->sort()->implode(', ');

        $tutorState = trim($data['user']->getState->state_name ?? '');

        $gradeIds = $plans->pluck('grade_id')
            ->unique()
            ->filter();

        $gradeNames = Grade::whereIn('id', $gradeIds)
            ->pluck('grade_name', 'id');

        $branchIds = $plans->pluck('branch_id')
            ->unique()
            ->filter();

        $branchNames = Branch::whereIn('id', $branchIds)
            ->pluck('branch_name', 'id');

        $learningPrograms = collect();

        foreach ($plans as $plan) {

            $programs = AcademicProgram::where('status', 1)
                ->where('grade_id', $plan->grade_id)
                ->where('branch_id', $plan->branch_id)
                ->whereRaw(
                    'LOWER(TRIM(state)) = ?',
                    [strtolower($tutorState)]
                )
                ->get();

            foreach ($programs as $program) {

                $learningPrograms->push((object) [

                    'id' => $program->id,

                    'name' => $program->name,

                    'type' => $program->program_type,

                    'subject' => $branchNames[$program->branch_id] ?? '',

                    'year_levels' => $gradeNames[$program->grade_id] ?? '',

                    'grade_id' => $program->grade_id,

                    'branch_id' => $program->branch_id,

                    'state' => $program->state,

                ]);
            }
        }
        $learningPrograms = $learningPrograms
            ->unique(function ($program) {

                $name = strtolower(trim($program->name));

                $name = str_replace('fractions', 'fraction', $name);

                $name = preg_replace('/[^a-z0-9]/', '', $name);

                return $name . '-' . $program->grade_id . '-' . $program->branch_id;

            })
            ->values();
        $data['learningPrograms'] = $learningPrograms;
        $data['learningProgramsCount'] = $learningPrograms->count();
     $gradeNames = $plans->pluck('getGrade.grade_name')
            ->filter()
            ->unique()
            ->values();

        $data['year_levels'] = $gradeNames->implode(', ');

        $slots = $data['user']->getMyAvailability()->where('status', 'A')->get();
        $data['availability'] = $slots->isNotEmpty() ? 'Yes' : 'No';

        $dayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
        $days     = $slots->pluck('day')->map(function ($d) { return (int) $d; })->unique()->sort()->values();

        if ($days->isEmpty()) {
            $data['availability_summary'] = 'Not available';
        } else {
            $isRun = $days->count() === ($days->last() - $days->first() + 1); 
             $range = $days->count() === 1
                ? $dayNames[$days->first()]
                : ($isRun
                    ? $dayNames[$days->first()] . '–' . $dayNames[$days->last()]
                    : $days->map(function ($d) use ($dayNames) { return $dayNames[$d]; })->implode(', '));

            $hasMultiple = $slots->groupBy('day')->contains(function ($g) { return $g->count() > 1; });
            $data['availability_summary'] = $range . ($hasMultiple ? ' · multiple slots' : '');
        }

        $data['tutor_wwcc'] = [];

        $exist_taf = TutorApplicationFormsModel::selectRaw('MIN(id) as id')
            ->where('status', '!=', 2)
            ->groupBy('tutor_id')
            ->pluck('id')
            ->toArray();

        if (count($exist_taf) != 0) {
            $data['tutor_wwcc'] = TutorWWCCModel::where('tutor_id', $id)
                ->whereIn('tutor_app_id', $exist_taf)
                ->orderBy('id', 'asc')
                ->get();
        }
          return view('admin.modules.tutor_management.view_tutor_overview')->with($data);
    }  catch(\Exception $e){
        \Log::error($e->getMessage());
        session()->flash("error",$e->getMessage());
        return redirect()->back();
    }
}

    public function viewTutorAdvancePage($id,Request $request){
        try{
            $data['user'] = User::with(['getTimezone','getState','getNationality'])->where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['tutor_to_ref']=TutorToRef::where('tutor_id',$id)->first();
            $data['state']=State::orderBy('id','asc')->get();
            $data['lan']=Language::orderBy('id')->get();
            $data['tutor_to_lan']=LangToTutor::with('languageName')->where('tutor_id',$id)->get();
            $data['total_lan']=LangToTutor::where('tutor_id',$id)->count();
            $data['states'] = State::get();

                if(@$data['user']){
                    return view('admin.modules.tutor_management.view_advance_page')->with($data);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }

        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function updateFreeTrailStatus(Request $request)
{
    $request->validate([
        'tutor_id' => 'required|integer',
        'status'   => 'required|integer|in:0,1',
    ]);

    $user = User::find($request->tutor_id);
    if (!$user) {
        return response()->json(['status' => false, 'message' => 'Tutor not found']);
    }

    $user->free_trial = $request->status;
    $user->save();

    return response()->json(['status' => true, 'message' => 'Free Trial status updated successfully']);
}

    public function updateFeaturedStatus(Request $request)
{
   $request->validate([
        'tutor_id' => 'required|integer|exists:users,id',
        'status'   => 'required|in:0,1',
    ]);

    \App\Models\User::where('id', $request->tutor_id)
        ->update(['featured' => $request->status]);

    return response()->json(['status' => true, 'message' => 'Featured status updated successfully.']);
}
    public function viewTutorshipPlans($id,Request $request){
        try{
            $data['user'] = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['states'] = State::get();
            $data['branch'] = Branch::select('branch_name')
                ->whereIn('branches.id', function ($q) use ($id) {
                    $q->select('branch_id')
                        ->from('tutorship_plan')
                        ->where('teacher_id', $id)
                        ->where('status', 'A');
                })
                ->orderBy('branch_name', 'asc')
                ->pluck('branch_name')
                ->unique()
                ->implode(', ');
              $data['availability'] = $data['user']->getMyAvailability()
                    ->where('status', 'A')
                    ->exists() ? 'Yes' : 'No';
                

            if(@$data['user']){
                return view('admin.modules.tutor_management.view_tutorship_plans')->with($data);
            }else{
                session()->flash("error","Tutor is not found associated with id : ".$id);
                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function viewTutorExperience($id,Request $request){
        try{
            $data['user'] = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['states'] = State::get();
                      $data['branch'] = Branch::select('branch_name')
                ->whereIn('branches.id', function ($q) use ($id) {
                    $q->select('branch_id')
                        ->from('tutorship_plan')
                        ->where('teacher_id', $id)
                        ->where('status', 'A');
                })
                ->orderBy('branch_name', 'asc')
                ->pluck('branch_name')
                ->unique()
                ->implode(', ');
              $data['availability'] = $data['user']->getMyAvailability()
                    ->where('status', 'A')
                    ->exists() ? 'Yes' : 'No';

            if(@$data['user']){
                return view('admin.modules.tutor_management.view_tutor_experience')->with($data);
            }else{
                session()->flash("error","Tutor is not found associated with id : ".$id);
                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function viewTutorRecognitions($id,Request $request){
        try{
            $data['user'] = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['states'] = State::get();
                      $data['branch'] = Branch::select('branch_name')
                ->whereIn('branches.id', function ($q) use ($id) {
                    $q->select('branch_id')
                        ->from('tutorship_plan')
                        ->where('teacher_id', $id)
                        ->where('status', 'A');
                })
                ->orderBy('branch_name', 'asc')
                ->pluck('branch_name')
                ->unique()
                ->implode(', ');
              $data['availability'] = $data['user']->getMyAvailability()
                    ->where('status', 'A')
                    ->exists() ? 'Yes' : 'No';

            if(@$data['user']){
                return view('admin.modules.tutor_management.view_tutor_recognitions')->with($data);
            }else{
                session()->flash("error","Tutor is not found associated with id : ".$id);
                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function viewTutorRighttoWork($id,Request $request){
        try{
            $data['user'] = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
                      $data['branch'] = Branch::select('branch_name')
                ->whereIn('branches.id', function ($q) use ($id) {
                    $q->select('branch_id')
                        ->from('tutorship_plan')
                        ->where('teacher_id', $id)
                        ->where('status', 'A');
                })
                ->orderBy('branch_name', 'asc')
                ->pluck('branch_name')
                ->unique()
                ->implode(', ');
              $data['availability'] = $data['user']->getMyAvailability()
                    ->where('status', 'A')
                    ->exists() ? 'Yes' : 'No';

            if(@$data['user']){
                $data['tutor_wwcc'] = [];
                $exist_taf = TutorApplicationFormsModel::selectRaw('MIN(id) as id')
                    ->Where('status', '!=', 2)
                    ->groupBy('tutor_id')
                    ->pluck('id')
                    ->toArray();
                if(count($exist_taf) != 0){
                    $data['tutor_wwcc'] = TutorWWCCModel::where('tutor_id',$id)->WhereIn('tutor_app_id', $exist_taf)->orderby('id','asc')->get();
                }
                
                return view('admin.modules.tutor_management.view_tutor_right_to_work')->with($data);
            }else{
                session()->flash("error","Tutor is not found associated with id : ".$id);
                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function viewTutorAcademic($id,Request $request){
        try{
            $data['user'] = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['states'] = State::get();
                      $data['branch'] = Branch::select('branch_name')
                ->whereIn('branches.id', function ($q) use ($id) {
                    $q->select('branch_id')
                        ->from('tutorship_plan')
                        ->where('teacher_id', $id)
                        ->where('status', 'A');
                })
                ->orderBy('branch_name', 'asc')
                ->pluck('branch_name')
                ->unique()
                ->implode(', ');
              $data['availability'] = $data['user']->getMyAvailability()
                    ->where('status', 'A')
                    ->exists() ? 'Yes' : 'No';

            if(@$data['user']){
                return view('admin.modules.tutor_management.view_tutor_academic')->with($data);
            }else{
                session()->flash("error","Tutor is not found associated with id : ".$id);
                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }

    public function sendAdminApproveMail($id){
        try{
            $data['user'] = User::where('id',$id)->first();
            $data['subject'] = "";
            if($data['user']->user_type == 'T'){
                $data['subject'] = "Admin approved your vtutor tutor account!Please login!";
            }
            if($data['user']->user_type == 'U'){
                if($data['user']->student_type == 'G'){
                    $data['subject'] = "Admin approved your vtutor gurdain account!Please login!";
                }
                if($data['user']->student_type == 'P'){
                    $data['subject'] = "Admin approved your vtutor parent account!Please login!";
                }
                if($data['user']->student_type == 'S'){
                    $data['subject'] = "Admin approved your vtutor student account!Please login!";
                }
            }
            Mail::send(new AdminApproveMail($data));
        }catch(\Exception $e){
            \Log::error($e->getMessage());
        }
    }
    public function ajaxTutorDuplicateEmailCheck(Request $request){
        try{
            $email = trim($request->email);
            $isExistEmail = User::where(['email'=>@$request->email])->whereNotIn('id',[@$request->id])->whereIn('status',['A','I','AA','U'])->first();
            if(@$isExistEmail){
                return 'false';
            }else{
                return 'true';
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            return 'true';
        }
    }
    public function ajaxTutorDuplicatePhoneCheck(Request $request){
        try{
            $phone = trim($request->phone);
            $isExistPhone = User::where(['phone'=>@$request->phone])->whereNotIn('id',[@$request->id])->whereIn('status',['A','I','AA','U'])->first();
            if(@$isExistPhone){
                return 'false';
            }else{
                return 'true';
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            return 'true';
        }
    }
    public function tutorManagement(Request $request){
        $columnIndex = $request->order[0]['column'];
        $columnSortOrder = $request->order[0]['dir'];
        // $users = User::where(['user_type'=>'T'])->whereNotIn('status',['D']);
        $users = User::where(['user_type'=>'T'])->whereIn('status',['A', 'I', 'R']);
        if(@$request->columns['1']['search']['value']){
            $users = $users->where(function($query) use($request) {
                $query->Where('f_name','like','%'.$request->columns['1']['search']['value'].'%')
                ->orWhere('l_name','like','%'.$request->columns['1']['search']['value'].'%')
                ->orWhere('unique_id','like','%'.$request->columns['1']['search']['value'].'%')
                ->orWhere('email','like','%'.$request->columns['1']['search']['value'].'%')
                ->orWhere(\DB::raw("CONCAT(`f_name`, ' ', `l_name`)"), 'like', '%' . $request->columns['1']['search']['value'] . '%')
                ->orWhere('phone','like','%'.$request->columns['1']['search']['value'].'%');
            });
        }
        if(@$request->columns['2']['search']['value'] == 'A'){

            $users = $users->where(function($query) use($request) {
                // $query->Where('status',$request->columns['2']['search']['value']);
                $query->where('status', 'A')
                    ->where(function ($q) {
                        $q->where('subscription', '!=', 'S')
                            ->orWhere('draft', '!=', 'N');
                    });
            });
            $data["re"] = @$request->columns['2']['search']['value'];

        }
        if(@$request->columns['2']['search']['value'] == 'R'){

            $users = $users->where(function($query) use($request) {
                $query->Where('status',$request->columns['2']['search']['value']);
            });
            $data["re"] = @$request->columns['2']['search']['value'];

        }
        if(@$request->columns['2']['search']['value'] == 'C'){

            $users = $users->where(function($query) use($request) {
                $query->Where('status',$request->columns['2']['search']['value']);
            });
            $data["re"] = @$request->columns['2']['search']['value'];

        }
        if(@$request->columns['2']['search']['value'] == 'AA'){

            $users = $users->where(function($query) use($request) {
                $query->Where(['status'=>$request->columns['2']['search']['value'],'draft'=>'Y']);
            });
            $data["re"] = @$request->columns['2']['search']['value'];

        }
        if(@$request->columns['2']['search']['value'] == 'I'){

            $users = $users->where(function($query) use($request) {
                $query->Where('status',$request->columns['2']['search']['value']);
            });
            $data["re"] = @$request->columns['2']['search']['value'];

        }
        if(@$request->columns['2']['search']['value'] == 'U'){

            $users = $users->where(function($query) use($request) {
                $query->Where('status',$request->columns['2']['search']['value']);
            });
            $data["re"] = @$request->columns['2']['search']['value'];

        }
        if(@$request->columns['2']['search']['value'] == 'draft'){

            $users = $users->where(function($query) use($request) {
                $query->Where(['status'=>'AA','draft'=>'N']);
            });
            $data["re"] = @$request->columns['2']['search']['value'];

        }
        if(@$request->columns['2']['search']['value'] == 'AP'){

            $users = $users->where(function($query) use($request) {
                $query->Where(['status'=>'A','subscription'=>'S','draft'=>'N']);
            });
            $data["re"] = @$request->columns['2']['search']['value'];

        }
        // if(@$request->columns['6']['search']['value']){
        //     $users = $users->where(function($query) use($request) {
        //         $query->where(['draft'=>$request->columns['6']['search']['value'],'status'=>'AA']);
        //     });

        // }
        // if(@$request->columns['5']['search']['value'] != 'N'){
        //     $users = $users->where(function($query) use($request) {
        //         $query->Where('platform_type',$request->columns['5']['search']['value']);
        //     });
        // }
        // if(@$request->columns['5']['search']['value'] == 'google'){
        //     $users = $users->where(function($query) use($request) {
        //         $query->Where('platform_type','google');
        //     });
        // }
        // if(@$request->columns['5']['search']['value'] == 'facebook'){
        //     $users = $users->where(function($query) use($request) {
        //         $query->Where('platform_type','facebook');
        //     });
        // }
        // if(@$request->columns['5']['search']['value'] == 'web'){
        //     $users = $users->where(function($query) use($request) {
        //         $query->Where('platform_type',NULL);
        //     });
        // }
        // if(@$request->columns['5']['search']['value'] == 'N'){
        //     $users = $users->where(function($query) use($request) {
        //         $query->Where('platform_id',NULL);
        //     });
        // }
        if(@$request->columns['3']['search']['value']){
            $users = $users->where(function($query) use($request) {
                $query->whereBetween('created_at',[@$request->columns['3']['search']['value']." 00:00:00", @$request->columns['4']['search']['value']." 23:59:59"]);
            });
        }
        if(@$request->columns['4']['search']['value']){
            $users = $users->where(function($query) use($request) {
                $query->whereBetween('created_at',[@$request->columns['3']['search']['value']." 00:00:00", @$request->columns['4']['search']['value']." 23:59:59"]);
            });
        }
        if (@$request->columns[5]['search']['value'] == 'Y') {
    $users = $users->whereHas('getMyAvailability', function ($q) {
        $q->where('status', 'A');
    });
}

if (@$request->columns[5]['search']['value'] == 'N') {
    $users = $users->whereDoesntHave('getMyAvailability', function ($q) {
        $q->where('status', 'A');
    });
}

// 6 → Featured filter
if ($request->columns[6]['search']['value'] !== null && $request->columns[6]['search']['value'] !== '') {
    $users = $users->where('featured', $request->columns[6]['search']['value']);
}

// 7 → Free Trial filter
if ($request->columns[7]['search']['value'] !== null && $request->columns[7]['search']['value'] !== '') {
    $users = $users->where('free_trial', $request->columns[7]['search']['value']);
}
if ($request->columns[11]['search']['value'] !== null &&
    $request->columns[11]['search']['value'] !== '') {

    $users->where('state', $request->columns[11]['search']['value']);
}
        $ps =  $users->count();
        $pp = $users;
        $pp = $pp->count();
        $limit = $request->length;
        $p = $users = $users;
        $p =  $p->count();
         if($columnIndex == 0) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('unique_id','asc');
            } else {
                $users = $users->orderBy('unique_id','desc');
            }
        }
        if($columnIndex == 1) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('f_name','asc');
            } else {
                $users = $users->orderBy('f_name','desc');
            }
        }
        if($columnIndex == 2) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('email','asc');
            } else {
                $users = $users->orderBy('email','desc');
            }
        }
        if($columnIndex == 3) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('phone','asc');
            } else {
                $users = $users->orderBy('phone','desc');
            }
        }
        if($columnIndex == 4) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('created_at','asc');
            } else {
                $users = $users->orderBy('created_at','desc');
            }
        }
        if($columnIndex == 5) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('platform_type','asc');
            } else {
                $users = $users->orderBy('platform_type','desc');
            }
        }
        if($columnIndex == 6) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('status','asc');
            } else {
                $users = $users->orderBy('status','desc');
            }
        }
        if($columnIndex == 7) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('updated_at','asc');
            } else {
                $users = $users->orderBy('updated_at','desc');
            }
        }
        if($columnIndex == 8) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        
        $users = $users->with('status_change_user')->orderBy('id','desc')->skip($request->start)->take($request->length)->get();
       $users->transform(function ($value) {

    // Availability: YES if any availability row exists (status = 'A')
    $value->availability = $value->getMyAvailability()
                                ->where('status', 'A')
                                ->exists() ? 'Y' : 'N';

    // Featured toggle HTML already exists
    $value->featured_button = '<label class="switch">
        <input type="checkbox" class="featuredToggle" data-id="'.$value->id.'" '.($value->featured == 1 ? 'checked' : '').'>
        <span class="slider round"></span>
    </label>';
    $value->free_trial_button = '<label class="switch">
    <input type="checkbox" class="freeTrailToggle" data-id="'.$value->id.'" '.($value->free_trial == 1 ? 'checked' : '').'>
    <span class="slider"></span>
</label>';

    return $value;
});
        $data['aaData'] = $users;
        $data["draw"] = intval($request->draw);
        $data['iTotalRecords'] = $ps;
        $data["iTotalDisplayRecords"] = $pp;
        $data['total_approve'] = User::where('user_type','T')->whereIn('status',['A'])->Where('subscription', 'S')->Where('draft', 'N')->count();
        $total_active = User::where('user_type','T')->whereIn('status',['A'])->count();
        $data['total_active'] = $total_active - $data['total_approve'];
        $data['total_reject'] = User::where('user_type','T')->whereIn('status',['R'])->count();
        $data['total_inactive'] = User::where('user_type','T')->whereIn('status',['I'])->count();
        $data['total_in_progress'] = User::where(['user_type'=>'T','draft'=>'Y'])->whereIn('status',['AA'])->count();
        $data['total_unverified'] = User::where('user_type','T')->whereIn('status',['U'])->count();
        $data['total_submitted'] = User::where(['user_type'=>'T','draft'=>'N'])->whereIn('status',['AA'])->count();
        $data['total_closed'] = User::where(['user_type'=>'T'])->whereIn('status',['C'])->count();
        // $data['total_submitted'] = User::where('user_type'=>'T','draft'=>'N')->whereIn('status',['AA'])->count();
        // $data['total_closed'] = User::where('user_type','T')->whereIn('status',['C'])->count();
        return response()->json($data);
    }
    public function getDuetutorManagement(Request $request){
        $columnIndex = $request->order[0]['column'];
        $columnSortOrder = $request->order[0]['dir'];
        $users = User::where(['user_type'=>'T'])->whereNotIn('status',['D','U']);
        if(@$request->columns['1']['search']['value']){
            $users = $users->where(function($query) use($request) {
                $query->Where('f_name','like','%'.$request->columns['1']['search']['value'].'%')
                ->orWhere('l_name','like','%'.$request->columns['1']['search']['value'].'%')
                ->orWhere('email','like','%'.$request->columns['1']['search']['value'].'%')
                ->orWhere(\DB::raw("CONCAT(`f_name`, ' ', `l_name`)"), 'like', '%' . $request->columns['1']['search']['value'] . '%')
                ->orWhere('phone','like','%'.$request->columns['1']['search']['value'].'%');
            });
        }
        if(@$request->columns['2']['search']['value']){
            $users = $users->where(function($query) use($request) {
                $query->Where('status',$request->columns['2']['search']['value']);
            });
        }
        // if(@$request->columns['5']['search']['value'] != 'N'){
        //     $users = $users->where(function($query) use($request) {
        //         $query->Where('platform_type',$request->columns['5']['search']['value']);
        //     });
        // }
        if(@$request->columns['5']['search']['value'] == 'google'){
            $users = $users->where(function($query) use($request) {
                $query->Where('platform_type','google');
            });
        }
        if(@$request->columns['5']['search']['value'] == 'facebook'){
            $users = $users->where(function($query) use($request) {
                $query->Where('platform_type','facebook');
            });
        }
        if(@$request->columns['5']['search']['value'] == 'web'){
            $users = $users->where(function($query) use($request) {
                $query->Where('platform_type',NULL);
            });
        }
        // if(@$request->columns['5']['search']['value'] == 'N'){
        //     $users = $users->where(function($query) use($request) {
        //         $query->Where('platform_id',NULL);
        //     });
        // }
        if(@$request->columns['3']['search']['value']){
            $users = $users->where(function($query) use($request) {
                $query->whereBetween('created_at',[@$request->columns['3']['search']['value']." 00:00:00", @$request->columns['4']['search']['value']." 23:59:59"]);
            });
        }
        if(@$request->columns['4']['search']['value']){
            $users = $users->where(function($query) use($request) {
                $query->whereBetween('created_at',[@$request->columns['3']['search']['value']." 00:00:00", @$request->columns['4']['search']['value']." 23:59:59"]);
            });
        }
        $ps =  $users->count();
        $pp = $users;
        $pp = $pp->count();
        $limit = $request->length;
        $p = $users = $users;
        $p =  $p->count();
         if($columnIndex == 0) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        if($columnIndex == 1) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('f_name','asc');
            } else {
                $users = $users->orderBy('f_name','desc');
            }
        }
        if($columnIndex == 2) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('email','asc');
            } else {
                $users = $users->orderBy('email','desc');
            }
        }
        if($columnIndex == 3) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('phone','asc');
            } else {
                $users = $users->orderBy('phone','desc');
            }
        }
        if($columnIndex == 4) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('created_at','asc');
            } else {
                $users = $users->orderBy('created_at','desc');
            }
        }
        if($columnIndex == 5) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('status','asc');
            } else {
                $users = $users->orderBy('status','desc');
            }
        }
        if($columnIndex == 6) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('platform_type','asc');
            } else {
                $users = $users->orderBy('platform_type','desc');
            }
        }
        if($columnIndex == 7) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        if($columnIndex == 8) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        $users = $users->orderBy('id','desc')->skip($request->start)->take($request->length)->get();
        $data['aaData'] = $users;
        $data["draw"] = intval($request->draw);
        $data['iTotalRecords'] = $ps;
        $data["iTotalDisplayRecords"] = $pp;
        return response()->json($data);
    }
    public function academicManagement(Request $request){
        $columnIndex = $request->order[0]['column'];
        $columnSortOrder = $request->order[0]['dir'];
        $users = TutorAcademic::where('status','!=','D');
        $ps =  $users->count();
        $pp = $users;
        $pp = $pp->count();
        $limit = $request->length;
        $p = $users = $users;
        $p =  $p->count();
        if($columnIndex == 0) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        if($columnIndex == 1) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        if($columnIndex == 2) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        // if($columnIndex == 3) {
        //     if($columnSortOrder == 'asc') {
        //         $users = $users->orderBy('status','asc');
        //     } else {
        //         $users = $users->orderBy('status','desc');
        //     }
        // }
        // if($columnIndex == 4) {
        //     if($columnSortOrder == 'asc') {
        //         $users = $users->orderBy('id','asc');
        //     } else {
        //         $users = $users->orderBy('id','desc');
        //     }
        // }
        $users = $users->orderBy('id','desc')->skip($request->start)->take($request->length)->get();
        $data['aaData'] = $users;
        $data["draw"] = intval($request->draw);
        $data['iTotalRecords'] = $ps;
        $data["iTotalDisplayRecords"] = $pp;
        return response()->json($data);
    }
    public function expManagement(Request $request){
        $columnIndex = $request->order[0]['column'];
        $columnSortOrder = $request->order[0]['dir'];
        $users = TutorExperience::where('status','!=','D');
        $ps =  $users->count();
        $pp = $users;
        $pp = $pp->count();
        $limit = $request->length;
        $p = $users = $users;
        $p =  $p->count();
        if($columnIndex == 0) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        if($columnIndex == 1) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        if($columnIndex == 2) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        // if($columnIndex == 3) {
        //     if($columnSortOrder == 'asc') {
        //         $users = $users->orderBy('status','asc');
        //     } else {
        //         $users = $users->orderBy('status','desc');
        //     }
        // }
        // if($columnIndex == 4) {
        //     if($columnSortOrder == 'asc') {
        //         $users = $users->orderBy('id','asc');
        //     } else {
        //         $users = $users->orderBy('id','desc');
        //     }
        // }
        $users = $users->orderBy('id','desc')->skip($request->start)->take($request->length)->get();
        $data['aaData'] = $users;
        $data["draw"] = intval($request->draw);
        $data['iTotalRecords'] = $ps;
        $data["iTotalDisplayRecords"] = $pp;
        return response()->json($data);
    }
    public function recManagement($id,Request $request){
        $columnIndex = $request->order[0]['column'];
        $columnSortOrder = $request->order[0]['dir'];
        $users = TutorRecognision::where('teacher_id',$id)->where('status','!=','D');
        $ps =  $users->count();
        $pp = $users;
        $pp = $pp->count();
        $limit = $request->length;
        $p = $users = $users;
        $p =  $p->count();
        if($columnIndex == 0) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        if($columnIndex == 1) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        if($columnIndex == 2) {
            if($columnSortOrder == 'asc') {
                $users = $users->orderBy('id','asc');
            } else {
                $users = $users->orderBy('id','desc');
            }
        }
        // if($columnIndex == 3) {
        //     if($columnSortOrder == 'asc') {
        //         $users = $users->orderBy('status','asc');
        //     } else {
        //         $users = $users->orderBy('status','desc');
        //     }
        // }
        // if($columnIndex == 4) {
        //     if($columnSortOrder == 'asc') {
        //         $users = $users->orderBy('id','asc');
        //     } else {
        //         $users = $users->orderBy('id','desc');
        //     }
        // }
        $users = $users->orderBy('id','desc')->skip($request->start)->take($request->length)->get();
        $data['aaData'] = $users;
        $data["draw"] = intval($request->draw);
        $data['iTotalRecords'] = $ps;
        $data["iTotalDisplayRecords"] = $pp;
        return response()->json($data);
    }
    /*
    * Method        : index
    * Description   : This method is used to manage tutors!
    * Author        : Jayatri
    */
    public function index(Request $request){
        try{
            $data['total_approve'] = User::where('user_type','T')->whereIn('status',['A'])->Where('subscription', 'S')->Where('draft', 'N')->count();
            $total_active = User::where('user_type','T')->whereIn('status',['A'])->count();
            $data['total_active'] = $total_active - $data['total_approve'];
            $data['total_reject'] = User::where('user_type','T')->whereIn('status',['R'])->count();
            $data['total_inactive'] = User::where('user_type','T')->whereIn('status',['I'])->count();
            $data['tot_submitted'] = User::where(['user_type'=>'T','status'=>'AA','draft'=>'N'])->count();
            $data['tot_in_progress'] = User::where(['user_type'=>'T','status'=>'AA'])->count();
            $data['tot_unverified'] = User::where(['user_type'=>'T','status'=>'U'])->count();
            $data['tot_closed'] = User::where(['user_type'=>'T','status'=>'C'])->count();
            // $data['users'] = User::where(['user_type'=>'T'])->whereNotIn('status',['D']);
            // if(@$request->all()) {
            //     if(@$request->keyword) {
            //         $data['users'] = $data['users']->where(function($q) use($request){
            //             $q->where(\DB::raw("CONCAT(`f_name`, ' ', `l_name`)"), 'like', '%' . $request->keyword . '%')
            //             ->orwhere('l_name', 'like', '%' . $request->keyword . '%')
            //             ->orwhere('f_name', 'like', '%' . $request->keyword . '%')
            //             ->orwhere('email', 'like', '%' . $request->keyword . '%')
            //             ->orwhere('phone', 'like', '%' . $request->keyword . '%');
            //         });
            //     }
            //     if(@$request->status) {
            //         $data['users'] = $data['users']->where('status', $request->status);
            //     }
            //     if(@$request->created_at || @$request->to_date) {
            //         $data['users'] = $data['users']->where(function($q8) use($request) {
            //             $q8 = $q8->whereBetween('created_at',[@$request->created_at." 00:00:00", @$request->to_date." 23:59:59"]);
            //         });
            //     }
            //     if(@$request->platform_type) {
            //         $data['users'] = $data['users']->where('platform_type', $request->platform_type);
            //     }
            //     if(@$request->gender) {
            //         $data['users'] = $data['users']->where('platform_type', $request->gender);
            //     }

            // }
            // $data['users']= $data['users']->paginate(10);
            // $data['key'] = @$request->all();
              $data['states'] = State::orderBy('state_name', 'ASC')
               ->get(['id', 'state_name']);
    
            return view('admin.modules.tutor_management.manage_tutors')->with($data);
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }

    public function indexTutor(Request $request)
    {
        try {
            $data['states']     = State::orderBy('state_name', 'asc')->pluck('state_name', 'id')->all();
            $data['yearLevels'] = Grade::where('status', 'A')->orderByRaw("CAST(SUBSTRING(grade_name, 6) AS UNSIGNED) ASC")->pluck('grade_name', 'id')->all();
            $data['subjects']   = Branch::where('status', 'A')->orderBy('branch_name', 'asc')->pluck('branch_name', 'id')->all();
            $data['learningPrograms'] = AcademicProgram::where('status', 1)
                ->selectRaw('MIN(id) as id, TRIM(name) as name')
                ->groupByRaw('TRIM(name)')
                ->orderBy('name', 'asc')
                ->pluck('name', 'id')
                ->all();
            $data['programTypes'] = AcademicProgram::where('status', 1)
                ->whereNotNull('program_type')
                ->where('program_type', '!=', '')
                ->distinct()
                ->orderBy('program_type', 'asc')
                ->pluck('program_type', 'program_type')
                ->all();
            return view('admin.modules.tutor_management.manage_tutor_details')->with($data);
        } catch (\Exception $e) {
            session()->flash("error", $e->getMessage());
            return redirect()->back();
        }
    }
    public function downloadTutorDetails(Request $request)
{
        $users = User::where('user_type', 'T')
        ->where('status', 'A')
        ->where('subscription', 'S')
        ->where('draft', 'N');

            if ($request->filled('name')) {
                $s = $request->name;

                $users->where(function ($q) use ($s) {
                    $q->where('f_name', 'like', "%$s%")
                        ->orWhere('l_name', 'like', "%$s%")
                        ->orWhere('email', 'like', "%$s%")
                        ->orWhere('phone', 'like', "%$s%")
                        ->orWhere(
                            DB::raw("CONCAT(`f_name`, ' ', `l_name`)"),
                            'like',
                            "%$s%"
                        );
                });
            }

            if ($request->filled('state')) {
                $users->where('state', $request->state);
            }

            if ($request->filled('year_level')) {
                $users->whereIn('id', TutorshipPlan::where('status', 'A')
                    ->where('grade_id', $request->year_level)
                    ->pluck('teacher_id'));
            }

            if ($request->filled('subject')) {
                $users->whereIn('id', TutorshipPlan::where('status', 'A')
                    ->where('branch_id', $request->subject)
                    ->pluck('teacher_id'));
            }

           if ($request->filled('learning_program')) {

        $programName = trim($request->learning_program);

        $matchingPrograms = AcademicProgram::where('status', 1)
            ->whereRaw('TRIM(name) = ?', [$programName])
            ->get(['grade_id', 'branch_id']);

            if ($matchingPrograms->isNotEmpty()) {

                $users->whereIn('id', function ($query) use ($matchingPrograms) {

                    $query->select('tp.teacher_id')
                        ->from('tutorship_plan as tp')
                        ->where('tp.status', 'A')
                        ->where(function ($q) use ($matchingPrograms) {

                            foreach ($matchingPrograms as $program) {

                                $q->orWhere(function ($sub) use ($program) {

                                    $sub->where('tp.grade_id', $program->grade_id)
                                        ->where('tp.branch_id', $program->branch_id);

                                });
                            }
                        });
                });

            } else {

                $users->whereRaw('1 = 0');
            }
        }

            if ($request->filled('program_type')) {

                $matchingPrograms = AcademicProgram::where('status', 1)
                    ->where('program_type', $request->program_type)
                    ->get(['grade_id', 'branch_id']);

                $users->whereIn('id', function ($query) use ($matchingPrograms) {

                    $query->select('teacher_id')
                        ->from('tutorship_plan')
                        ->where('status', 'A')
                        ->where(function ($q) use ($matchingPrograms) {

                            foreach ($matchingPrograms as $program) {
                                $q->orWhere(function ($sub) use ($program) {
                                    $sub->where('grade_id', $program->grade_id)
                                        ->where('branch_id', $program->branch_id);
                                });
                            }

                        });
                });
            }

            $pageUsers = $users->with(['getState', 'tutorSkillsCapability'])
                ->orderBy('f_name', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $gradeNames = Grade::pluck('grade_name', 'id');
            $branchNames = Branch::pluck('branch_name', 'id');

            $plans = TutorshipPlan::where('status', 'A')
                ->whereIn('teacher_id', $pageUsers->pluck('id'))
                ->get(['teacher_id', 'grade_id', 'branch_id'])
                ->groupBy('teacher_id');

            $programsByKey = AcademicProgram::where('status', 1)
                ->get(['name', 'program_type', 'grade_id', 'branch_id'])
                ->groupBy(function ($p) {
                    return $p->grade_id . '-' . $p->branch_id;
                });

            
        $t = '';

        $t .= '<table border="1" style="border-collapse:collapse;">
            <tr>
                <th style="border:1px solid black;background-color:lime">First Name</th>
                <th style="border:1px solid black;background-color:lime">Last Name</th>
                <th style="border:1px solid black;background-color:lime">State</th>
                <th style="border:1px solid black;background-color:lime">Year Levels</th>
                <th style="border:1px solid black;background-color:lime">Subjects</th>
                <th style="border:1px solid black;background-color:lime">Program Type</th>
                <th style="border:1px solid black;background-color:lime">Learning Programs</th>
                <th style="border:1px solid black;background-color:lime">Skill Tag</th>
                <th style="border:1px solid black;background-color:lime">Capability Statement</th>
            </tr>';

        foreach ($pageUsers as $u) {

            $tp = $plans->get($u->id, collect());

            $years = $tp->pluck('grade_id')->unique()
                ->map(function ($id) use ($gradeNames) {
                    return $gradeNames[$id] ?? '';
                })
                ->filter()
                ->values()
                ->implode(', ');

            $subjects = $tp->pluck('branch_id')->unique()
                ->map(function ($id) use ($branchNames) {
                    return $branchNames[$id] ?? '';
                })
                ->filter()
                ->values()
                ->implode(', ');

            $programs = $tp->map(function ($p) use ($programsByKey) {
                $key = $p->grade_id . '-' . $p->branch_id;

                return $programsByKey->has($key)
                    ? $programsByKey[$key]->pluck('name')->all()
                    : [];
            })->flatten()->filter()->unique()->values()->implode(', ');

            $programTypes = $tp->map(function ($p) use ($programsByKey) {
                $key = $p->grade_id . '-' . $p->branch_id;

                return $programsByKey->has($key)
                    ? $programsByKey[$key]->pluck('program_type')->all()
                    : [];
            })->flatten()->filter()->unique()->values()->implode(', ');

            $state = optional($u->getState)->state_name ?? '';
            $skills = optional($u->tutorSkillsCapability)->skills ?? '';
            $capabilities = optional($u->tutorSkillsCapability)->capabilities ?? '';

            $t .= '<tr>
                <td style="border:1px solid black;">' . e($u->f_name) . '</td>
                <td style="border:1px solid black;">' . e($u->l_name) . '</td>
                <td style="border:1px solid black;">' . e($state) . '</td>
                <td style="border:1px solid black;">' . e($years) . '</td>
                <td style="border:1px solid black;">' . e($subjects) . '</td>
                <td style="border:1px solid black;">' . e($programTypes) . '</td>
                <td style="border:1px solid black;">' . e($programs) . '</td>
                <td style="border:1px solid black;">' . e($skills) . '</td>
                <td style="border:1px solid black;">' . e($capabilities) . '</td>
            </tr>';
        }

        $t .= '</table>';


            return response($t)
                ->header(
                    'Content-Type',
                    'application/vnd.ms-excel; charset=UTF-8'
                )
                ->header(
                    'Content-Disposition',
                    'attachment; filename=TutorDetails.xls'
                )
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }
    public function tutorDetails(Request $request)
    {
        $users = User::where('user_type', 'T')
        ->where('status', 'A')
        ->where('subscription', 'S')
        ->where('draft', 'N');

    $total = (clone $users)->count();

        if ($request->filled('name')) {
            $s = $request->name;
            $users->where(function ($q) use ($s) {
                $q->where('f_name', 'like', "%$s%")
                ->orWhere('l_name', 'like', "%$s%")
                ->orWhere('email', 'like', "%$s%")
                ->orWhere('phone', 'like', "%$s%")
                ->orWhere(DB::raw("CONCAT(`f_name`, ' ', `l_name`)"), 'like', "%$s%");
            });
        }

        if ($request->filled('state')) {
            $users->where('state', $request->state);
        }

        if ($request->filled('year_level')) {
            $users->whereIn('id', TutorshipPlan::where('status', 'A')
                ->where('grade_id', $request->year_level)
                ->pluck('teacher_id'));
        }

        if ($request->filled('subject')) {
            $users->whereIn('id', TutorshipPlan::where('status', 'A')
                ->where('branch_id', $request->subject)
                ->pluck('teacher_id'));
        }
       if ($request->filled('program_type')) {

    $programs = AcademicProgram::where('status', 1)
        ->where('program_type', $request->program_type)
        ->get(['grade_id', 'branch_id']);

    $users->whereIn('id', function ($query) use ($programs) {

        $query->select('teacher_id')
            ->from('tutorship_plan')
            ->where('status', 'A')
            ->where(function ($q) use ($programs) {

                foreach ($programs as $program) {

                    $q->orWhere(function ($subQuery) use ($program) {
                        $subQuery->where('grade_id', $program->grade_id)
                            ->where('branch_id', $program->branch_id);
                    });

                }
            });
    });
}
    if ($request->filled('learning_program')) {

    $prog = AcademicProgram::where('name', $request->learning_program)
        ->where('status', 1)
        ->first();

    if ($prog) {

        $users->whereIn('id', TutorshipPlan::where('status', 'A')
            ->where('grade_id', $prog->grade_id)
            ->where('branch_id', $prog->branch_id)
            ->pluck('teacher_id'));

    } else {
        $users->whereRaw('1 = 0');
    }
}
        $filtered = (clone $users)->count();

        $pageUsers = $users->with('getState')
            ->orderBy('f_name', 'asc')
            ->orderBy('id', 'asc')
            ->skip((int) $request->start)
            ->take((int) ($request->length ?: 10))
            ->get();

        $gradeNames  = Grade::pluck('grade_name', 'id');
        $branchNames = Branch::pluck('branch_name', 'id');

        $plans = TutorshipPlan::where('status', 'A')
            ->whereIn('teacher_id', $pageUsers->pluck('id'))
            ->get(['teacher_id', 'grade_id', 'branch_id'])
            ->groupBy('teacher_id');

        $programsByKey = AcademicProgram::where('status', 1)
            ->get(['name', 'program_type', 'grade_id', 'branch_id'])
            ->groupBy(function ($p) {
                return $p->grade_id . '-' . $p->branch_id;
            });

        $rows = $pageUsers->map(function ($u) use ($plans, $gradeNames, $branchNames, $programsByKey) {

            $tp = $plans->get($u->id, collect());

            $years = $tp->pluck('grade_id')->unique()
                ->map(function ($id) use ($gradeNames) {
                    return $gradeNames[$id] ?? '';
                })
                ->filter()
                ->values()
                ->implode(', ');

            $subjects = $tp->pluck('branch_id')->unique()
                ->map(function ($id) use ($branchNames) {
                    return $branchNames[$id] ?? '';
                })
                ->filter()
                ->values()
                ->implode(', ');

            $programs = $tp->map(function ($p) use ($programsByKey) {

                $k = $p->grade_id . '-' . $p->branch_id;

                return $programsByKey->has($k)
                    ? $programsByKey[$k]->pluck('name')->all()
                    : [];

            })->flatten()->filter()->unique()->values()->implode(', ');

            $programTypes = $tp->map(function ($p) use ($programsByKey) {

                $k = $p->grade_id . '-' . $p->branch_id;

                return $programsByKey->has($k)
                    ? $programsByKey[$k]->pluck('program_type')->all()
                    : [];

            })->flatten()->filter()->unique()->values()->implode(', ');

            return [
                'id'                   => $u->id,
                'f_name'               => $u->f_name ?? '',
                'l_name'               => $u->l_name ?? '',
                'tutor_id'               => $u->id ?? '',
                'email'                => $u->email ?? '',
                'state'                => optional($u->getState)->state_name ?? '',
                'year_levels'          => $years,
                'subjects'             => $subjects,
                'program_type'         => $programTypes,
                'learning_programs'    => $programs,
                'skills' => optional($u->tutorSkillsCapability)->skills ?? '',
                'capabilities' => optional($u->tutorSkillsCapability)->capabilities ?? '',
            ];
        });

        return response()->json([
            'draw'                 => (int) $request->draw,
            'recordsTotal'         => $total,
            'recordsFiltered'      => $filtered,
            'data'                 => $rows,
            'iTotalRecords'        => $total,
            'iTotalDisplayRecords' => $filtered,
        ]);
    }


public function saveAndShow(Request $request)
{
    $request->validate([
        'tutor_id' => 'required|exists:users,id',
        'skills' => 'nullable|string|max:80',
        'capabilities' => 'nullable|string|max:2000',
        'profile_video' => 'nullable|url',
        'teaching_philosophy' => 'nullable|string|max:400',
    ]);

    $user = User::findOrFail($request->tutor_id);

    $record = TutorSkillsCapability::where(
        'tutor_id',
        $user->id
    )->first();

    if (!$record) {
        $record = new TutorSkillsCapability();

        $record->tutor_id = $user->id;
        $record->skills = '';
        $record->capabilities = '';
        $record->video_url = '';
    }

    if ($request->has('skills')) {
        $record->skills = $request->input('skills', '');
    }

    if ($request->has('teaching_philosophy')) {
    $record->teaching_philosophy = $request->teaching_philosophy;
    }

    if ($request->has('capabilities')) {
        $record->capabilities = $request->input('capabilities', '');
    }

    if ($request->has('profile_video')) {
        $record->video_url = $request->input('profile_video', '');
    }

    $record->save();

    return response()->json([
        'success' => true,
        'message' => 'Public profile saved successfully.',
        'data' => $record
    ]);
}

public function viewTutorLearningPrograms($id)
{
    $user = User::with(['getState'])->findOrFail($id);

    $tutorState = trim($user->getState->state_name ?? '');

    $tutorshipPlans = TutorshipPlan::where('teacher_id', $id)
        ->where('status', 'A')
        ->get();

    $gradeIds = $tutorshipPlans->pluck('grade_id')->unique()->filter();

    $gradeNames = Grade::whereIn('id', $gradeIds)
        ->pluck('grade_name', 'id');

    $branchIds = $tutorshipPlans->pluck('branch_id')->unique()->filter();

    $branchNames = Branch::whereIn('id', $branchIds)
        ->pluck('branch_name', 'id');

    $learning_programs = collect();

    foreach ($tutorshipPlans as $plan) {

        $programs = AcademicProgram::where('status', 1)
            ->where('grade_id', $plan->grade_id)
            ->where('branch_id', $plan->branch_id)
            ->whereRaw('LOWER(TRIM(state)) = ?', [strtolower($tutorState)])
            ->get();

        foreach ($programs as $program) {

            $learning_programs->push((object) [
                'id' => $program->id,
                'name' => $program->name,
                'type' => $program->program_type,
                'subject' => $branchNames[$program->branch_id] ?? '',
                'year_levels' => $gradeNames[$program->grade_id] ?? '',
                'status' => 'Approved',
                'grade_id' => $program->grade_id,
                'branch_id' => $program->branch_id,
                'state' => $program->state,
            ]);
        }
    }

    // Remove duplicate programs for same year and branch
    $learning_programs = $learning_programs
        ->unique(function ($program) {

            $name = strtolower(trim($program->name));

            $name = str_replace('fractions', 'fraction', $name);

            $name = preg_replace('/[^a-z0-9]/', '', $name);

            return $name . '-' . $program->grade_id . '-' . $program->branch_id;
        })
        ->values();

    $available_programs = AcademicProgram::where('status', 1)
        ->whereNotIn('id', $learning_programs->pluck('id'))
        ->orderBy('name')
        ->get();
        $availability = $user->getMyAvailability()
        ->where('status', 'A')
        ->exists() ? 'Yes' : 'No';

    $tutor_subjects = $branchIds->map(function ($branchId) use ($branchNames) {
        return (object) [
            'name' => $branchNames[$branchId] ?? ''
        ];
    });

    return view('admin.modules.tutor_management.view_tutor_learning_programs', compact(
        'user',
        'learning_programs',
        'available_programs',
        'tutor_subjects',
        'tutorshipPlans',
        'availability'
    ));
}
  public function indexEnquiry(Request $request)
    {
        if (!$request->ajax()) {
           $allEnquiries = TutorEnquiry::with('messages')->get();
          $stats = [
            'total' => $allEnquiries->count(),

            'open' => $allEnquiries->filter(function ($e) {
                $lastStatus = $e->messages()
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->value('delivery_status');

                return !empty($e->email_verified_at)
                    && !in_array($lastStatus, ['failed', 'skipped'])
                    && $e->last_message_at
                    && $e->last_message_at->gt(now()->subMonth());
            })->count(),

            'attention' => $allEnquiries->filter(function ($e) {
                return in_array(
                    $e->messages()
                        ->orderByDesc('created_at')
                        ->orderByDesc('id')
                        ->value('delivery_status'),
                    ['failed', 'skipped']
                );
            })->count(),
        ];
            $tutors = User::where([
                'user_type' => 'T',
                'draft' => 'N'
            ])
            ->whereIn('status', ['AA', 'A'])
            ->select('id', 'f_name', 'l_name')
            ->orderBy('f_name', 'asc')
            ->get();

        $filters = [
                'q' => trim((string) $request->query('q', '')),
                'status' => (string) $request->query('status', ''),
                'days' => (string) $request->query('days', ''),
                'tutor_id' => (string) $request->query('tutor_id', ''),

            ];

            return view(
                'admin.modules.tutor_management.manage_tutor_enquiries',
                compact('stats', 'filters','tutors')
            );
        }

    $query = TutorEnquiry::with(['tutor', 'branch']);

    $search = trim((string) $request->input('q'));

    if ($search !== '') {
        $like = '%' . $search . '%';

        $query->where(function ($w) use ($like) {
            $w->where('reference_id', 'like', $like)
                ->orWhere('sender_name', 'like', $like)
                ->orWhereHas('tutor', function ($t) use ($like) {
                    $t->whereRaw(
                        "CONCAT(f_name, ' ', l_name) LIKE ?",
                        [$like]
                    );
                })
                ->orWhereHas('branch', function ($b) use ($like) {
                    $b->where('branch_name', 'like', $like);
                });
        });
    }

    if ($request->filled('tutor_id')) {
        $query->where('tutor_id', $request->input('tutor_id'));
    }

    if ((int) $request->input('days') > 0) {
        $query->where(
            'last_message_at',
            '>=',
            now()->subDays((int) $request->input('days'))
        );
    }

    $rows = $query->orderByDesc('last_message_at')->get();

    $rows->transform(function ($e) {

        if (empty($e->email_verified_at)) {
            $status = 'pending_verification';
        }

    elseif (in_array(
        $e->messages()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('delivery_status'),
        ['failed', 'skipped']
    )) {
        $status = 'delivery_failed';
    }

        elseif (
            $e->last_message_at &&
            $e->last_message_at->lte(now()->subMonth())
        ) {
            $status = 'closed';
        }

        else {
            $status = 'open';
        }

        $e->dynamic_status = $status;

        return $e;
    });

    if ($request->filled('status')) {
        $rows = $rows->filter(function ($e) use ($request) {
            return $e->dynamic_status === $request->input('status');
        })->values();
    }

    $filtered = $rows->count();

    $start = max(0, (int) $request->input('start'));
    $length = min(100, max(1, (int) $request->input('length', 10)));

    $paginatedRows = $rows->slice($start, $length)->values();

    return response()->json([
        'draw' => (int) $request->input('draw'),

        'recordsTotal' => TutorEnquiry::count(),

        'recordsFiltered' => $filtered,

        'data' => $paginatedRows->map(fn ($e) => [
            'id' => $e->id,
            'reference_id' => $e->reference_id,

        'parent' => $e->sender_name ?: '—',

            'tutor' => trim(
                ($e->tutor->f_name ?? '') . ' ' .
                ($e->tutor->l_name ?? '')
            ) ?: '—',

            'subject' => $e->branch->branch_name ?? '—',

            'status' => $e->dynamic_status,

            'last_activity' => $e->last_message_at
                ? Carbon::parse($e->last_message_at)->format('j M Y, g:i A')
                : '—',
        ]),
    ]);

    }

    public function showEnquiry($id)
        {
            $e = TutorEnquiry::with([
                'tutor',
                'messages' => fn ($m) => $m->orderBy('created_at')
                    ->orderBy('id'),
            ])->findOrFail($id);

            return response()->json([
                'reference_id' => $e->reference_id,
                'status'       => $e->status,
                'parent_name'  => $e->sender_name,
                'is_guest'     => !$e->parent_user_id,

                'tutor' => trim(
                    ($e->tutor->f_name ?? '') . ' ' .
                    ($e->tutor->l_name ?? '')
                ) ?: '—',

                    'subject' => $e->branch->branch_name ?? '—',
                'verified' => (bool) $e->email_verified_at,

                'created' => $e->created_at
                    ? Carbon::parse($e->created_at)->format('j M Y, g:i A')
                    : '—',

                'messages' => $e->messages->map(fn ($m) => [
                    'sender_type'     => $m->sender_type,
                    'body'            => $m->message_body,
                    'delivery_status' => $m->delivery_status,

                    'time' => $m->created_at
                        ? Carbon::parse($m->created_at)->format('j M Y, g:i A')
                        : '—',
                ]),
            ]);
    }
public function manageTutorShipPlans($id,Request $request){
        try{
            $data['user'] = User::with(['getState'])->where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['tutorshipplans'] = TutorshipPlan::with(['getGrade','getSubject'])->where(['teacher_id'=>$id,'status'=>'A'])->paginate(10);
            // $data['key'] = @$request->all();
            return view('admin.modules.tutor_management.manage_tutorship_plans')->with($data);
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }

    public function manageTutorAcademic($id,Request $request){
        try{
            $data['user'] = User::with(['getState'])->where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['tutoracademic'] = TutorAcademic::with(['getFieldStudy','getUniversity'])->where(['teacher_id'=>$id])->paginate(10);
            // $data['key'] = @$request->all();
            return view('admin.modules.tutor_management.manage_tutoracademic')->with($data);
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function manageTutorRecognization($id,Request $request){
        try{
            $data['user'] = User::with(['getState'])->where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['tutor_recognitions'] = TutorRecognision::where(['teacher_id'=>$id])->whereNotIn('status',['D'])->paginate(10);
            // $data['key'] = @$request->all();
            return view('admin.modules.tutor_management.manage_tutor_recognition')->with($data);
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function manageTutorExperience($id,Request $request){
        try{
            $data['user'] = User::with(['getState'])->where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['tutorexps'] = TutorExperience::where(['teacher_id'=>$id])->whereNotIn('status',['D'])->paginate(10);
            // $data['key'] = @$request->all();
            return view('admin.modules.tutor_management.manage_tutor_exp')->with($data);
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function viewTutor($id,Request $request){
    try{
        
        $data['user'] = $user = User::with(['getState'])->where('id',$id)->first();
        $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
        $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
                  $data['branch'] = Branch::select('branch_name')
                ->whereIn('branches.id', function ($q) use ($id) {
                    $q->select('branch_id')
                        ->from('tutorship_plan')
                        ->where('teacher_id', $id)
                        ->where('status', 'A');
                })
                ->orderBy('branch_name', 'asc')
                ->pluck('branch_name')
                ->unique()
                ->implode(', ');
              $data['availability'] = $data['user']->getMyAvailability()
                    ->where('status', 'A')
                    ->exists() ? 'Yes' : 'No';

        if (@$data['user']) {

            // ⭐ Get tutor timezone from users table
            $tutorTimezone = $user->timezone_id ?? 'UTC';

            // ⭐ Convert tutor timezone string to valid format (optional)
            // If your timezone_id stores like 'Australia/Sydney', no change needed.

            $data['availablity'] = MyAvailability::where([
                'teacher_id' => $id,
                'status'     => 'A'
            ])->get()->map(function ($slot) use ($tutorTimezone) {

                // Build a date based on day index
                $dayIndex = (int) $slot->day; // 1 = Monday
                $baseDate = Carbon::now()->startOfWeek()->addDays($dayIndex);

                // Create UTC datetime (your DB likely stores UTC times)
                $fromUtc = Carbon::createFromFormat(
                    'Y-m-d H:i:s',
                    $baseDate->toDateString() . ' ' . $slot->from_time,
                    'UTC'
                );

                $toUtc = Carbon::createFromFormat(
                    'Y-m-d H:i:s',
                    $baseDate->toDateString() . ' ' . $slot->to_time,
                    'UTC'
                );

                // Handle overnight times
                if ($toUtc->lessThanOrEqualTo($fromUtc)) {
                    $toUtc->addDay();
                }

                // ⭐ Convert from UTC → tutor's timezone
                $slot->from_time_student = $fromUtc->copy()->setTimezone($tutorTimezone)->format('Y-m-d H:i');
                $slot->to_time_student   = $toUtc->copy()->setTimezone($tutorTimezone)->format('Y-m-d H:i');

                return $slot;
            });

            return view('admin.modules.tutor_management.view_tutor_info_availability')->with($data);
        
        } else {
            session()->flash("error","Tutor is not found associated with id : ".$id);
            return redirect()->back();
        }

    } catch(\Exception $e){
        \Log::error($e->getMessage());
        session()->flash("error",$e->getMessage());
        return redirect()->back();
    }
}
   public function deleteTutorshipPlan($id){
        TutorshipPlan::where('id',$id)->update(['status'=>'D']);
        $updateAvg['min_hourly_rate'] = TutorshipPlan::where(['status'=>'A','teacher_id'=>$id])->min('hourly_rate');
                            User::where('id',$id)->update($updateAvg);
        session()->flash("success"," Tutorship plan deleted successfully!");
        return redirect()->back();
    }
    public function editTutorAddPlan($id,Request $request){
        try{
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            if(@$request->all()){
                $isCountExist = 0;
                // $request->validate([
                //     'grade_id'=>'required'
                // ],[

                //     'grade_id.required'=>'Please select grade!Grade is required!'
                // ]);
                if(@$request->subject_id){
                    foreach(@$request->subject_id  as $subject){
                        $isExist = TutorshipPlan::where(['teacher_id'=>$id,'grade_id'=>$request->grade_id,'subject_id'=>$subject,'status'=>'A'])->first();
                        if(!@$isExist){
                            $addTutorshipPlan['teacher_id'] = $id;
                            $addTutorshipPlan['grade_id'] = $request->grade_id;
                            $addTutorshipPlan['subject_id'] = $subject;
                            $addTutorshipPlan['hourly_rate'] = $request->hourly_rate;
                            $addTutorshipPlan['status'] = "A";
                            $tutorshipplans = TutorshipPlan::create($addTutorshipPlan);
                            $updateAvg['min_hourly_rate'] = TutorshipPlan::where(['status'=>'A','teacher_id'=>$id])->min('hourly_rate');
                            User::where('id',$id)->update($updateAvg);
                            session()->flash("success"," Tutorship plans added successfully!");
                        }else{
                            $isCountExist = 1;
                            session()->flash("success"," Tutorship plans added successfully!But few combinations are already exist!");
                        }

                    }
                }
                if($isCountExist == 1){
                    session()->flash("error"," Some Tutorship plans added successfully!But few combinations are already exist!");
                }else{
                    session()->flash("success","Tutorship plans added successfully!");
                }

                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    
    public function addTutorAcademics($id,Request $request){
        try{
            if(@$request->all()){
                if(!@$request->qualification || !@$request->qualification_status || !@$request->field_of_study || !@$request->university || !@$request->effective_date){
                    session()->flash("error","Please provide all required fields !");
                    return redirect()->back();
                }
                // $request->validate([
                //     'qualification'=>'required',
                //     'qualification_status'=>'required',
                //     'field_of_study'=>'required',
                //     'university'=>'required',
                //     'effective_date'=>'required',
                // ]
                // ,[

                //     'qualification.required'=>'Please select qualification!'
                // ]
                // );
                $isExist = TutorAcademic::where(['teacher_id'=>$id,'qualification'=>$request->qualification,'qualification_status'=>$request->qualification_status,'field_of_study'=>$request->field_of_study,'university'=>$request->university,'effective_date'=>$request->effective_date])->first();
                if(!@$isExist){
                    $addTutorAcademic['teacher_id'] = $id;
                    $addTutorAcademic['qualification'] = $request->qualification;
                    $addTutorAcademic['qualification_status'] = $request->qualification_status;
                    $addTutorAcademic['field_of_study'] = $request->field_of_study;
                    $addTutorAcademic['university'] = $request->university;
                    $addTutorAcademic['effective_date'] = $request->effective_date;
                    $addTutorAcademic['status'] = 'A';
                    $tutorAcademic = TutorAcademic::create($addTutorAcademic);
                    session()->flash("success","Academic information added successfully!");
                    return redirect()->back();
                }else{
                    session()->flash("error","Academic information already exist!");
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function updateTutorAcademic($tutorExperienceid,Request $request){
        try{
            $tutorAcademicDtls = TutorAcademic::where('id',$tutorExperienceid)->first();
            if(@$tutorAcademicDtls){
                $id = $tutorAcademicDtls->teacher_id;
                $user = User::where('id',$id)->first();
                $field_studies = FieldOfStudy::get();
                $universities = University::get();
                $tutoracademics = TutorAcademic::with(['getFieldStudy','getUniversity'])->where(['teacher_id'=>$id])->paginate(10);
                if(@$request->all()){
                    if(!@$request->qualification || !@$request->qualification_status || !@$request->field_of_study || !@$request->university || !@$request->effective_date){
                        session()->flash("error","Please provide all required fields !");
                        return redirect()->back();
                    }
                    // $request->validate([
                    //     'qualification'=>'required',
                    //     'qualification_status'=>'required',
                    //     'field_of_study'=>'required',
                    //     'university'=>'required',
                    //     'effective_date'=>'required'
                    // ]);
                    // $isExist = TutorAcademic::where(['teacher_id'=>$id,'qualification'=>$request->qualification,'qualification_status'=>$request->qualification_status,'field_of_study'=>$request->field_of_study,'university'=>$request->university,'effective_date'=>$request->effective_date])->whereNotIn('id',$tutorExperienceid)->first();
                    // if(!@$isExist){
                        $addTutorAcademic['qualification'] = $request->qualification;
                        $addTutorAcademic['qualification_status'] = $request->qualification_status;
                        $addTutorAcademic['field_of_study'] = $request->field_of_study;
                        $addTutorAcademic['university'] = $request->university;
                        $addTutorAcademic['effective_date'] = $request->effective_date;
                        TutorAcademic::where('id',$tutorExperienceid)->update($addTutorAcademic);
                        session()->flash("success","Academic information added successfully!");
                        return redirect()->route('edit.tutor.academics',$id);
                    // }else{
                        // session()->flash("error","Academic information already exist!");
                        // return redirect()->back();
                    // }
                }else{
                    if(@$user){
                        return view('admin.modules.tutor_management.edit_tutor_academic')->with(['user'=>$user,'universities'=>$universities,'field_studies'=>$field_studies,'tutoracademics'=>$tutoracademics,'tutorAcademicDtls'=>$tutorAcademicDtls]);
                    }else{
                        session()->flash("error","Tutor is not found associated with id : ".$id);
                        return redirect()->back();
                    }
                }
            }else{
                session()->flash("error","Tutor academic is not associated with id!");
                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function addTutorExp($id,Request $request){
        try{
            if(@$request->all()){
                // $request->validate([
                //     'grade_id'=>'required'
                // ],[

                //     'grade_id.required'=>'Please select grade!Grade is required!'
                // ]);
                $isExist = TutorExperience::where(['teacher_id'=>$id,'organization'=>$request->organization,'job_title'=>$request->job_title,'year_of_exp'=>$request->year_of_exp])->first();
                if(!@$isExist){
                    if(@$request->to_year < @$request->from_year){
                        session()->flash("error","From year cannot be greater than to year !");
                        return redirect()->back();
                    }
                    $addTutorExp['teacher_id'] = $id;
                    $addTutorExp['organization'] = $request->organization;
                    $addTutorExp['job_title'] = $request->job_title;
                    $addTutorExp['year_of_exp'] = $request->year_of_exp;
                    $addTutorExp['from_year'] = @$request->from_year;
                    $addTutorExp['to_year'] = @$request->to_year;
                    if(@$request->description){
                        $addTutorExp['description'] = nl2br(@$request->description);
                    }

                    $addTutorExp['status'] = "A";
                    $tutorExp = TutorExperience::create($addTutorExp);
                    $tutorExpId = $tutorExp->id;
                    $get_exp_to_sub = ExpToSubject::where('exp_id',$tutorExpId)->get();
                    if(@$request->subject_id){
                        foreach(@$request->subject_id as $subject){
                            $isExistExpToSubject = ExpToSubject::where(['exp_id'=>$tutorExpId,'subject_id'=>$subject,'teacher_id'=>$id])->first();

                            if(!@$isExistExpToSubject){
                                $crTutprExpSubject['teacher_id'] = $id;
                                $crTutprExpSubject['exp_id'] = $tutorExpId;
                                $crTutprExpSubject['subject_id'] = $subject;
                                $expToSubject = ExpToSubject::create($crTutprExpSubject);
                                // dd($expToSubject);
                            }
                        }
                    }
                    if(@$get_exp_to_sub){
                        foreach(@$get_exp_to_sub as $s){
                          if(!in_array($s->subject_id,@$request->subject_id)){
                            $expToSubject = ExpToSubject::where(['exp_id'=>$tutorExpId,'subject_id'=>$s->subject_id,'teacher_id'=>$id])->first();
                            if(@$expToSubject){
                                ExpToSubject::where(['exp_id'=>$tutorExpId,'subject_id'=>$s->subject_id,'teacher_id'=>$id])->delete();
                            }
                          }
                        }
                    }
                    $tutor = User::where(['user_type'=>'T','status'=>'A','id'=>$id])->first();
                    if(@$tutor){
                        $updateTotalExp['total_experience'] = TutorExperience::where(['status'=>'A','teacher_id'=>$id])->sum('year_of_exp');
                        User::where(['user_type'=>'T','status'=>'A','id'=>$id])->update($updateTotalExp);
                    }
                    session()->flash("success","Experience information added successfully!");
                    return redirect()->back();
                }else{
                    session()->flash("error","Experience information already exist!");
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function addTutorRec($id,Request $request){
        try{
            if(@$request->all()){
                // $request->validate([
                //     'grade_id'=>'required'
                // ],[
                //     'grade_id.required'=>'Please select grade!Grade is required!'
                // ]);
                // $isExist = TutorRecognision::where(['teacher_id'=>$id,'organization'=>$request->organization])->first();
                // if(!@$isExist){
                    $addTutorRec['teacher_id'] = $id;
                    $addTutorRec['organization'] = @$request->organization;
                    $addTutorRec['recg_title'] = @$request->recg_title;
                    $addTutorRec['year_of_recg'] = @$request->year_of_recg;
                    if(@$request->description){
                        $addTutorRec['description'] = nl2br(@$request->description);
                    }

                    $addTutorRec['status'] = "A";
                    $tutorAcademic = TutorRecognision::create($addTutorRec);
                    session()->flash("success","Recognization information added successfully!");
                    return redirect()->back();
                // }else{
                    // session()->flash("error","Experience information already exist!");
                    // return redirect()->back();
                // }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function editTutorAcademics($id,Request $request){
        try{
            $data['user'] = $user = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['field_studies']=$field_studies = FieldOfStudy::get();
            $data['universities']=$universities = University::get();
            $data['tutoracademics']=$tutoracademics = TutorAcademic::with(['getFieldStudy','getUniversity'])->where(['teacher_id'=>$id])->paginate(10);
            if(@$request->all()){
            }else{
                if(@$user){
                    session(['is_authorized'=>0]);
                    // return view('admin.modules.tutor_management.edit_tutor_academic')->with(['user'=>$user,'universisties'=>$universities,'field_studies'=>$field_studies,'tutoracademics'=>$tutoracademics]);
                    return view('admin.modules.tutor_management.edit_tutor_academic')->with($data);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function updateTutorExp($tutorExpId,Request $request){

        try{
            $tutorExpDtls = TutorExperience::where(['id'=>$tutorExpId])->first();
            $subjects = Subject::where(['status'=>'A'])->orderBy('subject','asc')->get();
            $get_subject_id = ExpToSubject::where('exp_id',$tutorExpId)->pluck('subject_id')->toArray();
            $id = $tutorExpDtls->teacher_id;
            $user = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $tutorexp = TutorExperience::where(['teacher_id'=>$id])->whereNotIn('status',['D'])->paginate(10);
            $branches = Branch::where(['status'=>'A'])->get();
            if(@$request->all()){
                // $request->validate([
                //    'grade_id'=>'required'
                // ],[
                //    'grade_id.required'=>'Please select grade!Grade is required!'
                // ]);
                $isExist = TutorExperience::where(['teacher_id'=>$id,'organization'=>$request->organization,'job_title'=>$request->job_title,'year_of_exp'=>$request->year_of_exp,'from_year'=>$request->from_year,'to_year'=>@$request->to_year])->whereNotIn('id',[$tutorExpId])->first();
                if(!@$isExist){
                    if(@$request->to_year < @$request->from_year){
                        session()->flash("error","From year cannot be greater than to year !");
                        return redirect()->back();
                    }
                    $addTutorAcademic['teacher_id'] = $id;
                    $addTutorAcademic['organization'] = $request->organization;
                    $addTutorAcademic['job_title'] = $request->job_title;
                    $addTutorAcademic['year_of_exp'] = $request->year_of_exp;
                    $addTutorAcademic['from_year'] = @$request->from_year;
                    $addTutorAcademic['to_year'] = @$request->to_year;
                    if(@$request->description){
                        $addTutorAcademic['description'] = nl2br($request->description);
                    }
                    TutorExperience::where('id',$tutorExpId)->update($addTutorAcademic);
                    $get_exp_to_sub = ExpToSubject::where('exp_id',$tutorExpId)->get();
                    if(@$request->subject_id){
                        foreach(@$request->subject_id as $subject){
                            $isExistExpToSubject = ExpToSubject::where(['exp_id'=>$tutorExpId,'subject_id'=>$subject,'teacher_id'=>$id])->first();

                            if(!@$isExistExpToSubject){
                                $crTutprExpSubject['teacher_id'] = $id;
                                $crTutprExpSubject['exp_id'] = $tutorExpId;
                                $crTutprExpSubject['subject_id'] = $subject;
                                $expToSubject = ExpToSubject::create($crTutprExpSubject);

                            }
                        }
                    }
                    if(@$get_exp_to_sub){
                        foreach(@$get_exp_to_sub as $s){
                          if(!in_array($s->subject_id,@$request->subject_id)){
                            $expToSubject = ExpToSubject::where(['exp_id'=>$tutorExpId,'subject_id'=>$s->subject_id,'teacher_id'=>$id])->first();
                            if(@$expToSubject){
                                ExpToSubject::where(['exp_id'=>$tutorExpId,'subject_id'=>$s->subject_id,'teacher_id'=>$id])->delete();
                            }
                          }
                        }
                    }
                    session()->flash("success","Tutor Experience information updated successfully!");
                    return redirect()->route('edit.tutor.experience',$id);
                }else{
                    session()->flash("error","Tutor Experience information with same combination of organization,job title,from year,to year already exist!");
                    return redirect()->back();
                }
            }else{
                if(@$user){
                    session(['is_authorized'=>0]);
                    $branches = Branch::where(['status'=>'A'])->get();
                    return view('admin.modules.tutor_management.edit_tutor_experience')->with(['user'=>$user,'tutorexp'=>$tutorexp,'tutorExpDtls'=>$tutorExpDtls,'subjects'=>$subjects,'get_subject_id'=>$get_subject_id,'branches'=>@$branches]);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function editTutorExp($id,Request $request){

        try{
            $user = User::where('id',$id)->first();
            $tutorexp = TutorExperience::where(['teacher_id'=>$id])->whereNotIn('status',['D'])->paginate(10);
            $subjects = Subject::where(['status'=>'A'])->orderBy('subject','asc')->get();
            $s2 = $subjects->sortBy('subject', SORT_NATURAL);
        $s2 = $s2->values()->all();
        $subjects = $s2;
            $get_subject_id = ExpToSubject::where('exp_id',$id)->pluck('subject_id')->toArray();
            $branches = Branch::where(['status'=>'A'])->get();
            if(@$request->all()){
            }else{
                if(@$user){

                    return view('admin.modules.tutor_management.edit_tutor_experience')->with(['user'=>$user,'tutorexp'=>$tutorexp,'subjects'=>$subjects,'get_subject_id'=>$get_subject_id,'branches'=>@$branches]);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function editTutorRec($id,Request $request){
        try{
            $data['user'] = $user = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            // $field_studies = FieldOfStudy::get();
            // $universities = University::get();
            $data['tutorRec']=$tutorRec = TutorRecognision::where(['teacher_id'=>$id])->whereNotIn('status',['D'])->paginate(10);
            if(@$request->all()){
            }else{
                if(@$user){
                    session(['is_authorized'=>0]);
                    // return view('admin.modules.tutor_management.edit_tutor_recognization')->with(['user'=>$user,'tutorRec'=>$tutorRec]);
                    return view('admin.modules.tutor_management.edit_tutor_recognization')->with($data);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function updateTutorRec($recId,Request $request){
        try{

            $tutorRecDtls = TutorRecognision::where(['id'=>$recId])->first();
            $id = $tutorRecDtls->teacher_id;
            $user = User::where('id',$id)->first();
            $tutorRec = TutorRecognision::where(['teacher_id'=>$id])->whereNotIn('status',['D'])->paginate(10);
            if(@$request->all()){
                $isExist = TutorRecognision::where(['organization'=>@$request->organization,'recg_title'=>@$request->recg_title,'year_of_recg'=>@$request->year_of_recg,'status'=>'A'])->whereNotIn('id',[$recId])->first();
                if(!@$isExist){
                    $updateTutorRec['organization'] = @$request->organization;
                $updateTutorRec['recg_title'] = @$request->recg_title;
                $updateTutorRec['year_of_recg'] = @$request->year_of_recg;
                if(@$request->description){

                    $updateTutorRec['description'] = nl2br($request->description);
                }
                TutorRecognision::where('id',$recId)->update($updateTutorRec);
                session()->flash("success","Recognization information updated successfully!");
                }else{
                    session()->flash("error","Combinations already exist!");
                }

                return redirect()->route('edit.tutor.rec',$id);
            }else{
                if(@$user){
                    return view('admin.modules.tutor_management.edit_tutor_recognization')->with(['user'=>$user,'tutorRec'=>$tutorRec,'tutorRecDtls'=>$tutorRecDtls]);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function deleteTutorAcademic($id){
        TutorAcademic::where('id',$id)->delete();
        session()->flash("success","Academic information deleted successfully!");
        return redirect()->back();
    }
    public function deleteTutorExp($id){
        TutorExperience::where('id',$id)->delete();
        session()->flash("success","Tutor Experience information deleted successfully!");
        return redirect()->back();
    }
    public function deleteTutorRec($id){
        TutorRecognision::where('id',$id)->update(['status'=>'D']);
        session()->flash("success","Tutor Recognization information deleted successfully!");
        return redirect()->back();
    }
    public function editTutorShipPlans($id,Request $request){
        try{
            $data['user'] = $user =  User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['subjects'] = Subject::where('status','A')->orderBy('subject','asc')->get();
            $data['grades'] = Grade::where(['status'=>'A'])->get();
            $data['branches'] = Branch::where(['status'=>'A'])->get();
            $data['tutorshipplans'] = TutorshipPlan::with(['getGrade','getSubject'])->where(['teacher_id'=>$id,'status'=>'A'])->paginate(10);
            if(@$request->all()){
            }else{
                if(@$user){
                    session(['is_authorized'=>0]);
                    // return view('admin.modules.tutor_management.edit_tutor_tutorship_plans')->with(['user'=>$user,'grades'=>$grades,'subjects'=>$subjects,'tutorshipplans'=>$tutorshipplans,'branches'=>@$branches]);
                    return view('admin.modules.tutor_management.edit_tutor_tutorship_plans')->with($data);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function updateTutorShipPlans($tutorshipplanid,Request $request){
        try{
            $tutorshipplandtls = TutorshipPlan::where('id',$tutorshipplanid)->first();
            $id = @$tutorshipplandtls->teacher_id;
            $data['user']=$user = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['subjects'] = $subjects = Subject::where('status','A')->orderBy('subject','asc')->get();
            $data['grades'] = $grades =  Grade::where('status','A')->get();
            $tutorshipplans = TutorshipPlan::with(['getGrade','getSubject'])->where(['teacher_id'=>$id,'status'=>'A'])->paginate(10);
            if(@$request->all()){
                if(@$request->subject_id){
                    $plan_data = TutorshipPlan::where(['teacher_id'=>$tutorshipplandtls->teacher_id,'grade_id'=>$tutorshipplandtls->grade_id,'hourly_rate'=>$tutorshipplandtls->hourly_rate,'status'=>'A'])->pluck('subject_id')->toArray();
                    foreach(@$plan_data as $subjectId){
                        $isSubjectDel = in_array($subjectId,@$request->subject_id);
                        if(!$isSubjectDel){
                            $isRowExist = TutorshipPlan::where(['teacher_id'=>$id,'grade_id'=>$request->grade_id,'subject_id'=>$subjectId,'status'=>'A'])->first();
                            if(@$isRowExist){
                                TutorshipPlan::where(['teacher_id'=>$id,'grade_id'=>$request->grade_id,'subject_id'=>$subjectId])->update(['status'=>'D']);
                                $updateAvg['min_hourly_rate'] = TutorshipPlan::where(['status'=>'A','teacher_id'=>$id])->min('hourly_rate');
                            User::where('id',$id)->update($updateAvg);
                            }else{
                                $crTutorshipPlan['teacher_id'] = $id;
                                $crTutorshipPlan['grade_id'] = $request->grade_id;
                                $crTutorshipPlan['subject_id'] = $subjectId;
                                $crTutorshipPlan['hourly_rate'] = $request->hourly_rate;
                                $crTutorshipPlan['status'] = 'A';
                                $t = TutorshipPlan::create($crTutorshipPlan);
                                $updateAvg['min_hourly_rate'] = TutorshipPlan::where(['status'=>'A','teacher_id'=>$id])->min('hourly_rate');
                            User::where('id',$id)->update($updateAvg);
                                session()->flash("success"," Tutorship plans updated successfully!");
                            }
                        }else{
                            $isRowExist = TutorshipPlan::where(['teacher_id'=>$id,'grade_id'=>$request->grade_id,'subject_id'=>$subjectId,'status'=>'A'])->first();
                            if(@$isRowExist){
                                $updTutorshipPlan['grade_id'] = $request->grade_id;
                                $updTutorshipPlan['subject_id'] = $subjectId;
                                $updTutorshipPlan['hourly_rate'] = $request->hourly_rate;
                                TutorshipPlan::where(['teacher_id'=>$id,'grade_id'=>$request->grade_id,'subject_id'=>$subjectId,'status'=>'A'])->update($updTutorshipPlan);
                                $updateAvg['min_hourly_rate'] = TutorshipPlan::where(['status'=>'A','teacher_id'=>$id])->min('hourly_rate');
                            User::where('id',$id)->update($updateAvg);
                                session()->flash("success"," Tutorship plans updated successfully!");
                            }else{
                                $updTutorshipPlan['grade_id'] = $request->grade_id;
                                $updTutorshipPlan['teacher_id'] = $id;
                                $updTutorshipPlan['subject_id'] = $subjectId;
                                $updTutorshipPlan['hourly_rate'] = $request->hourly_rate;
                                TutorshipPlan::create($updTutorshipPlan);
                                $updateAvg['min_hourly_rate'] = TutorshipPlan::where(['status'=>'A','teacher_id'=>$id])->min('hourly_rate');
                            User::where('id',$id)->update($updateAvg);
                                session()->flash("success"," Tutorship plans updated successfully!");
                            }

                        }
                    }
                    foreach(@$request->subject_id  as $subject){
                        $isRowExist = TutorshipPlan::where(['teacher_id'=>$id,'grade_id'=>$request->grade_id,'subject_id'=>$subject,'status'=>'A'])->first();

                        if(!@$isRowExist){

                            $crtTutorshipPlan['teacher_id'] = $id;
                            $crtTutorshipPlan['grade_id'] = $request->grade_id;
                            $crtTutorshipPlan['subject_id'] = $subject;
                            $crtTutorshipPlan['hourly_rate'] = $request->hourly_rate;
                            $crtTutorshipPlan['status'] = 'A';
                            $t = TutorshipPlan::create($crtTutorshipPlan);
                            $updateAvg['min_hourly_rate'] = TutorshipPlan::where(['status'=>'A','teacher_id'=>$id])->min('hourly_rate');
                            User::where('id',$id)->update($updateAvg);
                        }
                    }
                }
                return redirect()->route('edit.tutor.tutorship.plans',$id);
            }else{
                if(@$user){
                    $plan_data = TutorshipPlan::where(['teacher_id'=>$tutorshipplandtls->teacher_id,'grade_id'=>$tutorshipplandtls->grade_id,'hourly_rate'=>$tutorshipplandtls->hourly_rate,'status'=>'A'])->pluck('subject_id')->toArray();
                    // dd($plan_data);
                    // return view('admin.modules.tutor_management.edit_tutor_tutorship_plans')->with(['user'=>$user,'grades'=>$grades,'subjects'=>$subjects,'tutorshipplandtls'=>$tutorshipplandtls,'tutorshipplans'=>$tutorshipplans,'plan_data'=>$plan_data]);
                    return view('admin.modules.tutor_management.edit_tutor_tutorship_plans')->with($data);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }

    public function editTutorPersonalInfo($id,Request $request){
        try{
            $data['user'] = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['tutor_to_ref']=TutorToRef::where('tutor_id',$id)->first();
            $data['state']=State::orderBy('state_name','asc')->get();
            $data['lan']=Language::orderBy('id')->get();
            $data['tutor_to_lan']=LangToTutor::where('tutor_id',$id)->get();
            $data['total_lan']=LangToTutor::where('tutor_id',$id)->count();
            $data['states'] = State::orderBy('state_name','asc')->get();
            $data['timezonesLists']=TimezoneLists::orderBy('time_zone_name','asc')->get();
            if(@$request->all()){
                if(@$request->email){
                    $isExistEmail = User::where(['email'=>@$request->email])->whereNotIn('id',[$id])->whereIn('status',['A','I','AA','U'])->first();
                    if(@$isExistEmail){
                        session()->flash("error","Email-id already exist!");
                        return redirect()->back();
                    }
                }
                if(@$request->phone){
                    $isExistPhone = User::where(['phone'=>@$request->phone])->whereNotIn('id',[$id])->whereIn('status',['A','I','AA','U'])->first();
                    if(@$isExistPhone){
                        session()->flash("error","Phone no already exist!");
                        return redirect()->back();
                    }
                }


                // $updateTutor['f_name'] = @$request->f_name;
                // $updateTutor['l_name'] = @$request->l_name;
                if(@$request->email){
                    $updateTutor['email'] = @$request->email;
                }
                if(@$request->phone){
                    $updateTutor['phone'] = @$request->phone;
                }
                if(@$request->teacher_emp_status){
                    $updateTutor['teacher_emp_status'] = @$request->teacher_emp_status;
                }
                if(@$request->hours){
                    $updateTutor['hours'] = @$request->hours;
                }
                if(@$request->why_tutor){
                    $updateTutor['why_tutor'] = @$request->why_tutor;
                }
                if(@$request->work_with_child){
                    $updateTutor['work_with_child'] = @$request->work_with_child;
                }
                if(@$request->wwc_number){
                    $updateTutor['wwc_number'] = @$request->wwc_number;
                }
                if(@$request->criminal_case){
                    $updateTutor['criminal_case'] = @$request->criminal_case;
                }

                if(@$request->criminal_case == 'Y'){
                    $updateTutor['criminal_details'] = @$request->criminal_details;
                }else{
                    $updateTutor['criminal_details'] = NULL;
                }
                if(@$request->about_me){
                    $updateTutor['about_me'] = @$request->about_me;
                }

                if(@$request->img){
                    $image = $request->img;
                    $filename = time().'-'.rand(1000,9999).'.'.$image->getClientOriginalExtension();
                    $image->move('storage/teacher_profile_pic/', $filename);
                    $updateTutor['profile_pic'] = $filename;
                }

                $youtubesplit = explode("=",@$request->profile_video);
                if(@$request->address){
                    $updateTutor['address'] = @$request->address;
                }
                if(@$youtubesplit[1]){
                    $updateTutor['video_short_url'] = @$youtubesplit[1];
                }
                if(@$request->profile_video){
                    $updateTutor['profile_video'] = @$request->profile_video;
                }

                User::where('id',$id)->update($updateTutor);
                if(@$request->img){
                if(@$data['user']->profile_pic){
                    $image_path = 'storage/teacher_profile_pic/'.@$data['user']->profile_pic;
                    if(file_exists(@$image_path)){
                       unlink(@$image_path);
                    }
                }
                }
                $l = LangToTutor::where(['tutor_id'=>$id])->pluck('language_id')->toArray();
                $tl = $request->language;
                $archk = array_diff($l,$tl);
                foreach($archk as $aa){
                    LangToTutor::where(['tutor_id'=>$id,'language_id'=>$aa])->delete();
                }
                if($request->language){
                    //Insert language data
                    foreach($request->language as $val){
                        $isCheckL =LangToTutor::where(['tutor_id'=>$id,'language_id'=>$val])->first();
                        if(!@$isCheckL){
                            $nL['tutor_id'] = $id;
                            $nL['language_id'] = $val;
                            $nnn = LangToTutor::create($nL);
                        }

                    }
                }

                // $isTutorToRef = TutorToRef::where(['tutor_id'=>$id])->first();
                // if(@$isTutorToRef){
                //     $updTutorToRef['ref_1_f_name'] = @$request->ref_1_f_name;
                //     $updTutorToRef['ref_1_l_name'] = @$request->ref_1_l_name;
                //     $updTutorToRef['ref_1_email'] = @$request->ref_1_email;
                //     $updTutorToRef['ref_1_phone'] = @$request->ref_1_phone;
                //     $updTutorToRef['ref_1_relation'] = @$request->ref_1_relation;
                //     // $updTutorToRef['ref_2_name'] = @$request->ref_2_name;
                //     $updTutorToRef['ref_2_f_name'] = @$request->ref_2_f_name;
                //     $updTutorToRef['ref_2_l_name'] = @$request->ref_2_l_name;
                //     $updTutorToRef['ref_2_email'] = @$request->ref_2_email;
                //     $updTutorToRef['ref_2_phone'] = @$request->ref_2_phone;
                //     $updTutorToRef['ref_2_relation'] = @$request->ref_2_relation;
                //     TutorToRef::where(['tutor_id'=>$id])->update($updTutorToRef);
                // }else{
                //     $updTutorToRef['tutor_id'] = $id;
                //     $updTutorToRef['ref_1_f_name'] = @$request->ref_1_f_name;
                //     $updTutorToRef['ref_1_l_name'] = @$request->ref_1_l_name;
                //     $updTutorToRef['ref_1_email'] = @$request->ref_1_email;
                //     $updTutorToRef['ref_1_phone'] = @$request->ref_1_phone;
                //     $updTutorToRef['ref_1_relation'] = @$request->ref_1_relation;
                //     // $updTutorToRef['ref_2_name'] = @$request->ref_2_name;
                //     $updTutorToRef['ref_2_f_name'] = @$request->ref_2_f_name;
                //     $updTutorToRef['ref_2_l_name'] = @$request->ref_2_l_name;
                //     $updTutorToRef['ref_2_email'] = @$request->ref_2_email;
                //     $updTutorToRef['ref_2_phone'] = @$request->ref_2_phone;
                //     $updTutorToRef['ref_2_relation'] = @$request->ref_2_relation;
                //     $tutorCrt = TutorToRef::create($updTutorToRef);
                // }
                $data['user'] = User::where('id',$id)->first();
                session()->flash("success","Tutor personal information updated successfully! ");
                return redirect()->back();
            }else{
                if(@$data['user']){
                    return view('admin.modules.tutor_management.edit_tutor_personal_info')->with($data);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function editTutorAdvancePage($id,Request $request){
        try{
            $data['user'] = $user   = User::where('id',$id)->first();
            $data['next_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','>',$id)->min('id');
            $data['previous_id'] = User::whereIn('status',['I','A','U','AA'])->where('id','<',$id)->max('id');
            $data['tutor_to_ref']=TutorToRef::where('tutor_id',$id)->first();
            $data['state']=State::orderBy('state_name','asc')->get();
            $data['lan']=Language::orderBy('id')->get();
            $data['tutor_to_lan']=LangToTutor::where('tutor_id',$id)->get();
            $data['total_lan']=LangToTutor::where('tutor_id',$id)->count();
            $data['states'] = State::orderBy('state_name','asc')->get();
            $data['timezonesLists']=TimezoneLists::orderBy('time_zone_name','asc')->get();
            $data['nationalities']=Nationality::orderBy('name','asc')->get();

            if(@$request->all()){

                if(@$request->id_proof){
                    $unlnk=User::where('id',auth()->user()->id)->first();
                    @$prev_img = $unlnk->id_proof;
                    if(@$prev_img){
                        @unlink('storage/id_proof/'.$prev_img);
                    }
                    //this is for upload
                    $image = $request->id_proof;
                    $profile = time() . '-' . rand(1000, 9999) . '.' . $image->getClientOriginalExtension();
                    $image->move("storage/id_proof",$profile);
                    $user_pic_update=User::where('id',$user->id)->update(['id_proof'=>encrypt($profile)]);
                }
                if(@$request->residence_proof){
                    $unlnk=User::where('id',$user->id)->first();
                    @$prev_img = $unlnk->residence_proof;
                    if(@$prev_img){
                        @unlink('storage/residence_proof/'.$prev_img);
                    }
                    //this is for upload
                    $image = $request->residence_proof;
                    $profile = time() . '-' . rand(1000, 9999) . '.' . $image->getClientOriginalExtension();
                    $image->move("storage/residence_proof",$profile);
                    $user_pic_update=User::where('id',$user->id)->update(['residence_proof'=>encrypt($profile)]);


                }
                $curentUser = User::where(['id'=>$user->id])->first();
                if(@$curentUser){
                    if(@$curentUser->residence_proof && @$curentUser->id_proof){
                        $updPoints['document_score'] = 100;
                        User::where(['id'=>$user->id])->update($updPoints);
                    }
                    if(@$curentUser->residence_proof && !@$curentUser->id_proof){
                        $updPoints['document_score'] = 40;
                        User::where(['id'=>$user->id])->update($updPoints);
                    }
                    if(!@$curentUser->residence_proof && @$curentUser->id_proof){
                        $updPoints['document_score'] = 60;
                        User::where(['id'=>$user->id])->update($updPoints);
                    }


                }

                $upd['nationality_id'] = @$request->nationality_id;
        $upd['visa_type'] = @$request->visa_type;
        if(@$request->id_proof_type){
            $upd['id_proof_type'] = @$request->id_proof_type;
        }

        $upd['residence_id_proof_type'] = @$request->residence_id_proof_type;
        if(@$request->visa_expiry){
            $upd['visa_expiry'] = $request->visa_expiry;
        }

                // $upd['bank_name'] = @$request->bank_name;
                // $upd['bsb_code'] = @$request->bsb_code;
                // $upd['account_no'] = @$request->account_no;
                $upd['other_visa_type'] = @$request->other_visa_type;

                if(@$request->visa_expiry){
                    $upd['visa_expiry'] = @$request->visa_expiry;
                }else{
                    $upd['visa_expiry'] = NULL;
                }

                if(@$request->country){
                    $upd['country'] = @$request->country;
                }
                if(@$request->city){
                    $upd['city'] = @$request->city;
                }
                if(@$request->state){
                    $upd['state'] = @$request->state;
                }
                if(@$request->zip){
                    $upd['zip'] = @$request->zip;
                }
                if(@$request->address){
                    $upd['address'] = @$request->address;
                }
                if(@$request->phone){
                    $upd['phone'] = @$request->phone;
                }
                if(@$request->timezone_id){
                    $upd['timezone_id'] = @$request->timezone_id;
                }

                // $upd['bank_name'] = @$request->bank_name;
                // $upd['account_no'] = @$request->account_no;
                // $upd['account_name'] = @$request->account_name;

                // $upd['bsb_code'] = @$request->bsb_code;
                User::where(['id'=>$user->id])->update($upd);

                $data['user'] = User::where('id',$id)->first();
                session()->flash("success","Tutor advance page updated successfully! ");
                return redirect()->back();
            }else{
                if(@$data['user']){
                    return view('admin.modules.tutor_management.edit_advance_page')->with($data);
                }else{
                    session()->flash("error","Tutor is not found associated with id : ".$id);
                    return redirect()->back();
                }
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function changeStatus($id,Request $request){
        try{
            $user = User::where('id',$id)->first();
            if(@$user){
                if($user->status == 'AA'){
                  $updateStatus['status'] = 'A';
                  $status = "active";
                  User::where('id',$id)->update($updateStatus);
                  $this->sendAdminApproveMail($id,'approve');
                }elseif($user->status == 'A'){
                    $updateStatus['status'] = 'I';
                    $status = "inctive";
                    User::where('id',$id)->update($updateStatus);
                }elseif($user->status == 'I'){
                    $updateStatus['status'] = 'A';
                    $status = "active";
                    User::where('id',$id)->update($updateStatus);
                    $this->sendAdminApproveMail($id,'unblock');
                }elseif($user->status == 'U'){
                    if(@$user->user_type == 'T'){
                        $updateStatus['status'] = 'AA';
                        $status = "awaiting approval";
                    }else{
                        $updateStatus['status'] = 'A';
                        $status = "active";
                    }


                    User::where('id',$id)->update($updateStatus);
                    $this->sendAdminApproveMail($id,'verified');
                }
                session()->flash("success",$user->f_name." ".$user->l_name."'s status is ".$status);
                return redirect()->back();
            }else{
                session()->flash("error","Tutor is not found associated with id : ".$id);
                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function deleteTutor($id,Request $request){
        try{
            $user = User::where('id',$id)->first();
            if(@$user){
                $updateStatus['status'] = 'D';
                $status = "Deleted";
                User::where('id',$id)->update($updateStatus);
                session()->flash("success","Tutor deleted successfully!");
                return redirect()->back();
            }else{
                session()->flash("error","Tutor is not found associated with id : ".$id);
                return redirect()->back();
            }
        }catch(\Exception $e){
            \Log::error($e->getMessage());
            session()->flash("error",$e->getMessage());
            return redirect()->back();
        }
    }
    public function getTutorManagementList(Request $request)
{
    $data['students'] = User::where(['user_type' => 'T'])
        ->whereNotIn('status', ['D']);

    // FILTER 1: Name / Email / Phone
    if ($request->col1_filter) {
        $data['students'] = $data['students']->where(function($query) use ($request) {
            $query->where('f_name', 'like', '%' . $request->col1_filter . '%')
                ->orWhere('l_name', 'like', '%' . $request->col1_filter . '%')
                ->orWhere('email', 'like', '%' . $request->col1_filter . '%')
                ->orWhere(DB::raw("CONCAT(`f_name`, ' ', `l_name`)"), 'like', '%' . $request->col1_filter . '%')
                ->orWhere('phone', 'like', '%' . $request->col1_filter . '%');
        });
    }

    // FILTER 2: Status
    if ($request->col2_filter) {
        $data['students'] = $data['students']->where('status', $request->col2_filter);
    }

    // FILTER 3: From Date
    if ($request->col3_filter) {
        $from = $request->col3_filter . " 00:00:00";
        $to = $request->col3_filter . " 23:59:59";
        $data['students'] = $data['students']->whereBetween('created_at', [$from, $to]);
    }

    // FILTER 4: To Date
    if ($request->col4_filter) {
        $from = $request->col4_filter . " 00:00:00";
        $to = $request->col4_filter . " 23:59:59";
        $data['students'] = $data['students']->whereBetween('created_at', [$from, $to]);
    }

    // 🔥 FILTER 5: Availability (Yes / No)
    // Your Blade uses col7_filter for Availability
    if ($request->col5_filter == 'Y') {
        $data['students'] = $data['students']->whereHas('getMyAvailability', function ($q) {
            $q->where('status', 'A');
        });
    }
    if ($request->col5_filter == 'N') {
        $data['students'] = $data['students']->whereDoesntHave('getMyAvailability', function ($q) {
            $q->where('status', 'A');
        });
    }
if ($request->featured_filter !== null && $request->featured_filter !== '') {
    $data['students'] = $data['students']->where('featured', $request->featured_filter);
}

// FILTER: Free Trail
if ($request->free_trial_filter !== null && $request->free_trial_filter !== '') {
    $data['students'] = $data['students']->where('free_trial', $request->free_trial_filter);
}
    // GET DATA
    $data['students'] = $data['students']->orderBy('id', 'desc')->get();

    // EXPORT BUILD
    $t = '';
    $t .= '<table>
            <tr>
                <th style="border:1px solid black;background-color:lime">Name</th>
                <th style="border:1px solid black;background-color:lime">Email</th>
                <th style="border:1px solid black;background-color:lime">Phone</th>
                <th style="border:1px solid black;background-color:lime">Date Joined</th>
                <th style="border:1px solid black;background-color:lime">Availability</th>
                <th style="border:1px solid black;background-color:lime">Status</th>
                 <th style="border:1px solid black;background-color:lime">Featured</th>
            <th style="border:1px solid black;background-color:lime">Free Trial</th>
            </tr>';

    foreach ($data['students'] as $value) {

        // 🔥 Correct availability
        $availability = $value->getMyAvailability()->where('status', 'A')->exists()
            ? 'Yes'
            : 'No';

        // Status text
        if ($value->status == "U") $status = "Unverified";
        elseif ($value->status == "A") $status = "Active";
        elseif ($value->status == "I") $status = "Inactive";
        else $status = "";

        $t .= '
        <tr>
            <td style="border:1px solid black;">' . $value->f_name . ' ' . $value->l_name . '</td>
            <td style="border:1px solid black;">' . $value->email . '</td>
            <td style="border:1px solid black;">' . $value->phone . '</td>
            <td style="border:1px solid black;">' . $value->created_at . '</td>

            <!-- FIXED: Availability column -->
            <td style="border:1px solid black;">' . $availability . '</td>

            <td style="border:1px solid black;">' . $status . '</td>
               <td style="border:1px solid black;">' . ($value->featured ? 'Yes' : 'No') . '</td>

    <!-- NEW: FREE TRIAL -->
    <td style="border:1px solid black;">' . ($value->free_trial ? 'Yes' : 'No') . '</td>
        </tr>';
    }

    $t .= '</table>';

    header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    header("Content-Disposition: attachment; filename=TutorManagement.xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo $t;
}
}