@extends('layouts.app')

@php

$seoTitles = [

    'algebra-foundations' => 'Build Strong Algebra Foundations | V-Tutor',
    'classifying-living-things' => 'Classify Living Things | V-Tutor',
    'creative-writing-craft' => 'Creative Writing Techniques and Craft | V-Tutor',
    'ecosystems-food-webs-and-adaptations' => 'Ecosystems, Food Webs and Adaptations | V-Tutor',
    'forces-energy-transfer-and-circuits' => 'Forces, Energy Transfer and Circuits | V-Tutor',
    'fractions-foundations' => 'Learn the Foundations of Fractions | V-Tutor',
    'fractions-foundations-transition' => 'Fraction Foundations: A Step-by-Step Guide | V-Tutor',
    'graphing-essentials' => 'Essential Graphing Skills | V-Tutor',
    'graphing-results-and-interpreting-data' => 'Graph Results and Interpret Data | V-Tutor',
    'inference-skills' => 'Build Stronger Reading Inference Skills | V-Tutor',
    'life-cycles-and-habitats' => 'Explore Life Cycles and Habitats | V-Tutor',

    'master-algebra-concepts' => 'Master Core Algebra Concepts | V-Tutor',
    'master-core-number-skills' => 'Master Core Number Skills | V-Tutor',
    'master-critical-reading' => 'Master Critical Reading Skills | V-Tutor',
    'master-fraction-foundations' => 'Master Core Fraction Skills | V-Tutor',
    'master-fractions-decimals-percentages' => 'Master Fractions, Decimals and Percentages | V-Tutor',
    'master-fractions-foundations' => 'Build Strong Fraction Foundations | V-Tutor',
    'master-functions-calculus' => 'Master Functions and Calculus | V-Tutor',
    'master-naplan-prep-english' => 'Master English Skills for NAPLAN | V-Tutor',
    'master-naplan-prep-maths' => 'Master Maths Skills for NAPLAN | V-Tutor',
    'master-number-sense' => 'Master Number Sense | V-Tutor',
    'master-quadratics-algebra-functions' => 'Master Quadratics, Algebra and Functions | V-Tutor',
    'master-scientific-thinking' => 'Develop Strong Scientific Thinking Skills | V-Tutor',
    'master-written-expression' => 'Master Written Expression | V-Tutor',

    'mixtures-and-separation-transition' => 'Understand Mixtures and Separation | V-Tutor',

    'oc-core-test-prep-maths' => 'Opportunity Class Maths Test Preparation | V-Tutor',
    'oc-core-test-prep-reading' => 'Opportunity Class Reading Test Preparation | V-Tutor',
    'oc-core-test-prep-thinking' => 'Opportunity Class Thinking Skills Test Preparation | V-Tutor',

    'oc-crash-test-prep-maths' => 'Opportunity Class Maths Test Crash Course | V-Tutor',
    'oc-crash-test-prep-reading' => 'Opportunity Class Reading Test Crash Course | V-Tutor',
    'oc-crash-test-prep-thinking' => 'Opportunity Class Thinking Skills Crash Course | V-Tutor',

    'paragraph-writing' => 'How to Write a Clear Paragraph | V-Tutor',
    'paragraph-writing-transition' => 'Develop Clear, Well-Structured Paragraphs | V-Tutor',
    'peelteel-paragraphs' => 'Write Strong PEEL and TEEL Paragraphs | V-Tutor',
    'persuasion-and-modality-transition' => 'Persuasive Writing: Modality and Language | V-Tutor',
    'persuasive-paragraphs-transition' => 'How to Write Persuasive Paragraphs | V-Tutor',

    'physical-chemical-changes-transition' => 'Understand Physical and Chemical Changes | V-Tutor',
    'reading-with-evidence-transition' => 'Support Your Reading with Evidence | V-Tutor',
    'scientific-report-writing' => 'How to Write a Scientific Report | V-Tutor',
    'states-of-matter-transition' => 'Understand the States of Matter | V-Tutor',
    'text-features-and-purpose-transition' => 'Understand Text Features and Purpose | V-Tutor',
    'theme-character-and-setting-analysis' => 'Analyse Theme, Character and Setting | V-Tutor',
    'using-quotations-and-evidence' => 'Use Quotations and Evidence in Your Writing | V-Tutor',
    'variables-method-and-risksafety' => 'Variables, Scientific Methods and Lab Safety | V-Tutor',
    'vocabulary-and-context' => 'Build Vocabulary and Use Context Clues | V-Tutor',
    'writing-scientific-conclusions' => 'Write Strong Scientific Conclusions | V-Tutor',

];
$seoDescriptions = [

    'algebra-foundations' => "Explore build strong algebra foundations in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.",

    'classifying-living-things' => 'Explore classify living things in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'creative-writing-craft' => 'Explore creative writing techniques and craft in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'ecosystems-food-webs-and-adaptations' => 'Explore ecosystems, food webs and adaptations in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'forces-energy-transfer-and-circuits' => 'Explore forces, energy transfer and circuits in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'fractions-foundations' => 'Explore learn the foundations of fractions in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'fractions-foundations-transition' => 'Explore fraction foundations: a step-by-step guide in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'graphing-essentials' => 'Explore essential graphing skills in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'graphing-results-and-interpreting-data' => 'Explore graph results and interpret data in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'inference-skills' => 'Explore build stronger reading inference skills in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'life-cycles-and-habitats' => 'Explore explore life cycles and habitats in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-algebra-concepts' => 'Explore master core algebra concepts in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-core-number-skills' => 'Explore master core number skills in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-critical-reading' => 'Explore master critical reading skills in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-fraction-foundations' => 'Explore master core fraction skills in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-fractions-decimals-percentages' => 'Explore master fractions, decimals and percentages in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-fractions-foundations' => 'Explore build strong fraction foundations in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-functions-calculus' => 'Explore master functions and calculus in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-naplan-prep-english' => 'Explore master english skills for naplan in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-naplan-prep-maths' => 'Explore master maths skills for naplan in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-number-sense' => 'Explore master number sense in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-quadratics-algebra-functions' => 'Explore master quadratics, algebra and functions in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-scientific-thinking' => 'Explore develop strong scientific thinking skills in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'master-written-expression' => 'Explore master written expression in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'mixtures-and-separation-transition' => 'Explore understand mixtures and separation in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'oc-core-test-prep-maths' => 'Explore opportunity class maths test preparation in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'oc-core-test-prep-reading' => 'Explore opportunity class reading test preparation in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'oc-core-test-prep-thinking' => 'Explore opportunity class thinking skills test preparation in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'oc-crash-test-prep-maths' => 'Explore opportunity class maths test crash course in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'oc-crash-test-prep-reading' => 'Explore opportunity class reading test crash course in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'oc-crash-test-prep-thinking' => 'Explore opportunity class thinking skills crash course in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'paragraph-writing' => 'Explore how to write a clear paragraph in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'paragraph-writing-transition' => 'Explore develop clear, well-structured paragraphs in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'peelteel-paragraphs' => 'Explore write strong peel and teel paragraphs in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'persuasion-and-modality-transition' => 'Explore persuasive writing: modality and language in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'persuasive-paragraphs-transition' => 'Explore how to write persuasive paragraphs in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'physical-chemical-changes-transition' => 'Explore understand physical and chemical changes in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'reading-with-evidence-transition' => 'Explore support your reading with evidence in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'scientific-report-writing' => 'Explore how to write a scientific report in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'states-of-matter-transition' => 'Explore understand the states of matter in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'text-features-and-purpose-transition' => 'Explore understand text features and purpose in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'theme-character-and-setting-analysis' => 'Explore analyse theme, character and setting in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

    'using-quotations-and-evidence' => 'Explore use quotations and evidence in your writing in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',
    'variables-method-and-risksafety' => 'Explore variables, scientific methods and lab safety in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',
    'vocabulary-and-context' => 'Explore build vocabulary and use context clues in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',
    'writing-scientific-conclusions' => 'Explore write strong scientific conclusions in this V-Tutor learning program. Review the skills covered and decide whether it suits your students learning goals.',

];

$slug = $slug ?? request()->route('slug');

$pageTitle = $seoTitles[$slug] ?? 'Online Learning Programs | V-Tutor';
$pageDescription = $seoDescriptions[$slug] ?? 'Explore structured online learning programs with V-Tutor and develop essential English, Maths and Science skills.';


@endphp

@section('page_title', $pageTitle)

@section('meta_description', $pageDescription)

@section('left_part')
@include('include.header_menu_part')

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>

/* HERO SAME */
.hero {
  min-height: 30vh;
  position: relative;
  text-align: center;
  overflow: hidden;
}
.hero .hero-bg img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.hero .hero-overlay {
  position: absolute;
  inset: 0;
  background: rgba(90, 90, 90, 0.55);
  z-index: 2;
}
.hero .container {
  position: relative;
  z-index: 2;
  padding: 120px 15px;
}

.hero-title,
.hero h1 {
  color: #ffffff !important;
  font-size: 46px;
  font-weight: 700;
}

.hero .breadcrumb {
  background: transparent !important;
  padding: 0;
  margin-bottom: 15px;
}

.hero .breadcrumb-item,
.hero .breadcrumb-item a {
  color: #ffffff;
}

.top-programs-box {
  background: linear-gradient(
    135deg,
    #ffffff 0%,
    #ffffff 60%,
    rgba(215, 38, 61, 0.08) 100%
  );
  padding: 32px 34px;
  border-radius: 16px;
  padding: 40px;
  box-shadow: 0 20px 45px rgba(0,0,0,0.12);
}

/* PROGRESS (same modal) */
/* GRID */
.option-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
}
@media (max-width: 768px) {

  .variant-box {
    padding: 25px 15px;
    margin: 0;
    border-radius: 14px;
  }

  /* Grades - 2 columns */
  #step-year .option-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }

  /* States - 1 column */
  #step-state .option-grid {
    grid-template-columns: 1fr;
    gap: 12px;
  }

  .option-card {
    min-width: 0;
    width: 100%;
  }

  .option-content {
    width: 100%;
    box-sizing: border-box;
    padding: 18px 12px;
  }

  .option-icon {
    font-size: 25px;
  }

  .option-text {
    font-size: 15px;
    line-height: 1.3;
  }
}
/* CARD */
.option-card input { display:none; }

.option-content {
  border: 2px solid #e0e0e0;
  border-radius: 14px;
  padding: 22px;
  text-align: center;
  cursor: pointer;
  background: #fff;
  transition: all .25s ease;
}

/* ICON */
.option-icon {
  font-size: 30px;
  margin-bottom: 10px;
}

/* TEXT */
.option-text {
  font-size: 16px;
  font-weight: 600;
}

/* HOVER */
.option-content:hover {
  border-color: #b80f0a;
  background: #fff5f5;
  transform: translateY(-3px);
  box-shadow: 0 12px 28px rgba(0,0,0,0.12);
}

/* SELECTED */
.option-card input:checked + .option-content {
  border-color: #b80f0a;
  background: #fff5f5;
  box-shadow: 0 10px 25px rgba(184,15,10,0.18);
}
.variant-box {
  background: linear-gradient(180deg, #ffffff 0%, #fafafa 100%);
  border-radius: 18px;
  padding: 42px;
  position: relative;

  /* layered shadow = premium feel */
  box-shadow:
    0 18px 38px rgba(0, 0, 0, 0.08),
    0 8px 16px rgba(0, 0, 0, 0.06);

  margin: 10px; /* important for visibility */
}

/* Optional top highlight */
.variant-box::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 5px;
  border-radius: 18px 18px 0 0;
  background: linear-gradient(90deg, #b80f0a, #e53935);
}
</style>
@endsection


@section('content')
@php
$title = 'Learning Program';
@endphp
<!-- ================= HERO (Modern Card Header) ================= -->
@include('include.page_hero', [
    'title' => $title,
    'showBreadcrumb' => true
])

<!-- VARIANT SELECT -->
<section class="py-5">
<div class="container">

  <div class="variant-box">

      <div class="" id="progressBar" style="width:50%"></div>

    <!-- STEP 1 -->
    <div id="step-year" style="{{ !empty($selectedYear) ? 'display:none;' : '' }}">

    <h5 class="text-center mb-4">
      Which grade is your child currently in?
    </h5>

    <div class="option-grid">

    @foreach($programs->unique('grade_id') as $program)

    <label class="option-card">
      <input type="radio"
           class="year-option"
           data-year="{{ $program->grade_id }}">

      <div class="option-content">
        <div class="option-icon">🎓</div>
        <div class="option-text">
            {{ $program->grade->grade_name }}
        </div>
    </div>
    </label>

    @endforeach

</div>
</div>


<!-- STEP 2 -->
<div id="step-state" style="display:none;">

<h5 class="text-center mb-4">
 Which state are you in?
</h5>

<div class="option-grid">

@foreach($programs as $program)

<label class="option-card state-item"
       data-year="{{ $program->grade_id }}">

    <input type="radio"
           class="state-option"
           data-state="{{ strtolower(str_replace(' ', '-', $program->state)) }}">

    <div class="option-content">
        <div class="option-icon">📍</div>
        <div class="option-text">
            {{ $program->state }}
        </div>
    </div>

</label>

@endforeach

</div>
</div>

</div>
</div>
</section>


<script>
document.addEventListener("DOMContentLoaded", function () {

let selectedYear = "{{ $selectedYear ?? '' }}";
let slug = "{{ $slug }}";
let filteredStates = @json($filteredStates ?? []);

/* PRESELECT FLOW */
if(selectedYear){

    let visibleStates = [];

    document.querySelectorAll('.state-item').forEach(item => {

        const stateSlug = item.querySelector('.state-option').dataset.state;

        if(item.dataset.year == selectedYear &&
           (filteredStates.length === 0 || filteredStates.includes(stateSlug))){
            visibleStates.push(stateSlug);
        }
    });

   /*  AUTO REDIRECT IF ONLY 1 STATE */
    if(visibleStates.length === 1){
        window.location.href = `/program/${slug}?year=${selectedYear}&state=${visibleStates[0]}`;
        return;
    }

     /* SHOW STATE STEP */
    document.getElementById('step-state').style.display = "block";
    document.getElementById('progressBar').style.width = "100%";

    document.querySelectorAll('.state-item').forEach(item => {
        const stateSlug = item.querySelector('.state-option').dataset.state;

        item.style.display =
            (item.dataset.year == selectedYear &&
            (filteredStates.length === 0 || filteredStates.includes(stateSlug)))
            ? "block" : "none";
    });
}

/* YEAR SELECT */
document.querySelectorAll('.year-option').forEach(input => {

    input.addEventListener('change', function(){

        selectedYear = this.dataset.year;

        let visibleStates = [];

        document.querySelectorAll('.state-item').forEach(item => {
            if(item.dataset.year == selectedYear){
                visibleStates.push(item.querySelector('.state-option').dataset.state);
            }
        });

       /* ONLY ONE STATE */
        if(visibleStates.length === 1){
            window.location.href = `/program/${slug}?year=${selectedYear}&state=${visibleStates[0]}`;
            return;
        }

       /*  MULTIPLE STATES */
        document.getElementById('step-year').style.display = "none";
        document.getElementById('step-state').style.display = "block";
        document.getElementById('progressBar').style.width = "100%";

        document.querySelectorAll('.state-item').forEach(item => {
            item.style.display = item.dataset.year == selectedYear ? "block" : "none";
        });

    });

});

/* STATE SELECT */
document.querySelectorAll('.state-option').forEach(input => {

    input.addEventListener('change', function(){

        let selectedState = this.dataset.state;

        window.location.href =
            `/program/${slug}?year=${selectedYear}&state=${selectedState}`;

    });

});

});
</script>

@endsection


@section('footer')
@include('include.footer')
@endsection

@section('script')
@include('include.script')
@endsection