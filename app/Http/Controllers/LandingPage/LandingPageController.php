<?php

namespace App\Http\Controllers\LandingPage;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\AcademicProgram;
use App\Models\State;
use App\Models\Grade;
use App\Models\Branch;
use App\Models\TutorshipPlan;
use App\Models\TestimonialModel;
use App\Models\StudentClassBooking;
use App\Models\Banners;
use App\Models\Subject;
use App\Models\User;
use App\Models\Promotion;
use App\Models\FaqModel;
class LandingPageController extends Controller
{
    public function viewLandingPage(){
        //return redirect()->route('coming_soon_page');

        $data['states'] = State::orderBy('state_name','asc')->get();
        $data['grades'] = Grade::where(['status'=>'A'])->get();
        $data['tutors'] = User::with([
            'getTutorShipPlan.getSubject',
            'getTutorShipPlan.getGrade',
            'tutorSkillsCapability',
            'getTutorAcademic.getFieldStudy',
            'getTutorAcademic.getUniversity',
            'getTutorWWCC.state',
            'getMyAvailability',
            'tutorReviews',
                'getState',
        ])
        ->withCount([
            'tutorReviews as total_no_of_reviews'
        ])
        ->whereHas('getTutorWWCC')
        ->whereHas('getMyAvailability')
        ->where([
            'status' => 'A',
            'user_type' => 'T',
                'subscription' => 'S',
            'draft' => 'N'
        ])
        ->orderBy('avg_review', 'desc')
        ->inRandomOrder()
        ->get();
        $data['learning_programs'] = [];
        foreach ($data['tutors'] as $tutor) {

            $tutorState = trim($tutor->getState->state_name ?? '');

            $tutorshipPlans = TutorshipPlan::where('teacher_id', $tutor->id)
                ->where('status', 'A')
                ->get();

            $tutorPrograms = collect();

            foreach ($tutorshipPlans as $plan) {

                $programs = AcademicProgram::where('status', 1)
                    ->where('grade_id', $plan->grade_id)
                    ->where('branch_id', $plan->branch_id)
                    ->whereRaw('LOWER(TRIM(state)) = ?', [
                        strtolower($tutorState)
                    ])
                    ->get();

                foreach ($programs as $program) {

                    $tutorPrograms->push((object) [
                        'id' => $program->id,
                        'tutor_id' => $tutor->id,
                        'tutor_name' => $tutor->name,
                        'name' => $program->name,
                        'type' => $program->program_type,
                        'grade_id' => $program->grade_id,
                        'branch_id' => $program->branch_id,
                        'state' => $program->state,
                    ]);
                }
            }
    $data['learning_programs'][$tutor->id] = $tutorPrograms
        ->unique(function ($program) {

            $name = strtolower(trim($program->name));
            $name = str_replace('fractions', 'fraction', $name);
            $name = preg_replace('/[^a-z0-9]/', '', $name);

            return $name . '-' . $program->grade_id . '-' . $program->branch_id;
        })
                ->values();
        }
        $data['tutors'] = $data['tutors']
            ->filter(function ($tutor) use ($data) {
                return isset($data['learning_programs'][$tutor->id])
                    && $data['learning_programs'][$tutor->id]->isNotEmpty();
            })
            ->values();
        $tutorIds = $data['tutors']->pluck('id');
        $data['branch'] = Branch::select('branch_name')
                ->whereIn('branches.id', function ($q) use ($tutorIds) {
                    $q->select('branch_id')
                        ->from('tutorship_plan')
                        ->whereIn('teacher_id', $tutorIds)
                        ->where('status', 'A');
                })
                ->orderBy('branch_name', 'asc')
                ->pluck('branch_name')
                ->unique()
                ->implode(', ');  
        $data['featuredtutors'] = User::with(['getTutorShipPlan.getBranches'])->where(['status'=>'A','user_type'=>'T','featured'=>1])->get();
        $data['testimonials'] = TestimonialModel::where(['status'=>'A'])->get();
        $data['banners'] = Banners::orderBy('display_order')->get();
        $data['total_classes'] = StudentClassBooking::whereIn('booking_status',['CM'])->count();
        $data['total_hours'] = StudentClassBooking::with('getTutor')
    ->whereIn('booking_status', ['CM'])
    ->selectRaw('booking_status, ((SUM(TIME_TO_SEC(TIMEDIFF(to_time, from_time)))/60)/60) as shift_length')
    ->groupBy('booking_status')  // <--- Add this!
    ->orderBy('shift_length')
    ->get();

        $data['total_hours'] = $data['total_hours']->sum('shift_length');
        $data['total_subjects'] = Subject::whereIn('status',['A'])->count();
        $data['number_of_active_tutors'] = User::where(['user_type'=>'T'])->whereIn('status',['A'])->count();
        $data['promotion'] = Promotion::WhereDate('start_date', '<=', date('y-m-d'))->WhereDate('end_date', '>=', date('y-m-d'))->Where('status', 1)->first();
         $data['StudentFaqModel'] = FaqModel::where(['user_type' => 'U', 'status' => 'A'])->orderBy('display_order', 'asc')->limit(7)->get();
        return view('welcome')->with($data);
    }
}
