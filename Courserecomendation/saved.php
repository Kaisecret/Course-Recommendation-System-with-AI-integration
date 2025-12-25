<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: loginpage.php');
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Student';

/* -------- Find student_id from users -> students -------- */
$studentId = null;
$stmt = $conn->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($studentId);
$stmt->fetch();
$stmt->close();

/* -------- Get saved courses from DB -------- */
$savedRaw = [];
if ($studentId) {
    $stmt = $conn->prepare("
        SELECT course_id, created_at AS saved_at
        FROM saved_courses
        WHERE student_id = ?
        ORDER BY created_at DESC, id DESC
    ");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $savedRaw[] = [
            'course_id' => (int)$row['course_id'],
            'saved_at'  => $row['saved_at'],
        ];
    }
    $stmt->close();
}

/* -------- SAME COURSE LIST AS recomendation.php -------- */
/* IMPORTANT: db_id MUST MATCH recomendation.php EXACTLY    */

$courses = [

    /* ---------- STEM ---------- */
    [
        'db_id'           => 1,
        'slug'            => 'civil_eng',
        'name'            => 'BS Civil Engineering',
        'strandTag'       => 'STEM',
        'bestStrands'     => ['STEM'],
        'shortDescription'=> 'Design, construction, and maintenance of physical and naturally built environment.',
        'requiredSkills'  => ['Math', 'Physics', 'Design'],
        'careerPaths'     => ['Civil Engineer', 'Urban Planner', 'Project Manager'],
        'stepByStep'      => [
            'Choose the STEM strand and focus on Math and Physics (algebra, geometry, trigonometry).',
            'Join science or engineering clubs and join bridge-building or robotics contests.',
            'Practice sketching simple floor plans or road layouts and learn basic blueprint symbols.',
            'Research civil engineering schools and their admission requirements and board performance.',
        ],
        'advanceStudy'    => [
            'MS in Structural, Transportation, Geotechnical, or Water Resources Engineering.',
            'MBA or Master’s in Project Management for leadership roles in construction firms.',
        ],
        'guidance'        => [
            'Expect lots of Math and Physics; consistent review is more important than “talent”.',
            'Civil engineers often visit construction sites, so be ready for outdoor field work.',
            'Talk to practicing civil engineers to understand real workload and responsibilities.',
        ],
    ],
    [
        'db_id'           => 2,
        'slug'            => 'mechanical_eng',
        'name'            => 'BS Mechanical Engineering',
        'strandTag'       => 'STEM',
        'bestStrands'     => ['STEM'],
        'shortDescription'=> 'Design and analysis of machines, engines, and mechanical systems.',
        'requiredSkills'  => ['Math', 'Physics', 'Problem-Solving'],
        'careerPaths'     => ['Mechanical Engineer', 'Plant Engineer', 'Manufacturing Engineer'],
        'stepByStep'      => [
            'Take STEM and focus on Physics topics like motion, forces, and energy.',
            'Join robotics or machine-related clubs and tinker with small mechanical projects.',
            'Explore how engines and industrial machines work using videos and simple projects.',
        ],
        'advanceStudy'    => [
            'MS in Mechanical Engineering (thermal, design, mechatronics, manufacturing).',
            'Short courses in CAD, HVAC, automotive, or robotics.',
        ],
        'guidance'        => [
            'Work environments can be noisy and hot; be sure you are comfortable with that.',
            'Patience is needed for troubleshooting machines and systems.',
        ],
    ],
    [
        'db_id'           => 3,
        'slug'            => 'electrical_eng',
        'name'            => 'BS Electrical Engineering',
        'strandTag'       => 'STEM',
        'bestStrands'     => ['STEM'],
        'shortDescription'=> 'Design and operation of electrical systems such as power generation, distribution, and building wiring.',
        'requiredSkills'  => ['Math', 'Physics', 'Analysis'],
        'careerPaths'     => ['Electrical Engineer', 'Power Systems Engineer', 'Industrial Engineer'],
        'stepByStep'      => [
            'Choose STEM and pay attention to Physics topics on electricity and circuits.',
            'Practice with safe low-voltage electronics kits or basic Arduino projects if possible.',
            'Research schools with strong Electrical Engineering labs and power systems subjects.',
        ],
        'advanceStudy'    => [
            'MS in Electrical Engineering (power, control, electronics).',
            'Short courses on solar design, protection systems, or building wiring standards.',
        ],
        'guidance'        => [
            'Safety and attention to detail are critical when working with electricity.',
            'Expect both office-type design work and occasional on-site inspections.',
        ],
    ],
    [
        'db_id'           => 4,
        'slug'            => 'architecture',
        'name'            => 'BS Architecture',
        'strandTag'       => 'STEM',
        'bestStrands'     => ['STEM'],
        'shortDescription'=> 'Planning and designing buildings and spaces that are safe, functional, and aesthetic.',
        'requiredSkills'  => ['Design', 'Creativity', 'Math'],
        'careerPaths'     => ['Architect', 'Urban Designer', 'Interior Space Planner'],
        'stepByStep'      => [
            'Take STEM and strengthen geometry and basic drafting skills.',
            'Practice sketching houses and spaces and observe how people move inside them.',
            'Create a simple portfolio of drawings you can later refine in college.',
        ],
        'advanceStudy'    => [
            'Master’s in Architecture or Urban Planning.',
            'Short courses in CAD/BIM (AutoCAD, Revit) and sustainable design.',
        ],
        'guidance'        => [
            'Expect long hours doing plates and models; time management is important.',
            'Architecture mixes art and engineering; be ready for critiques of your designs.',
        ],
    ],
    [
        'db_id'           => 5,
        'slug'            => 'biology',
        'name'            => 'BS Biology',
        'strandTag'       => 'STEM',
        'bestStrands'     => ['STEM'],
        'shortDescription'=> 'In-depth study of living organisms and biological systems; often used as a pre-med course.',
        'requiredSkills'  => ['Science', 'Observation', 'Research'],
        'careerPaths'     => ['Researcher', 'Laboratory Scientist', 'Pre-med Student'],
        'stepByStep'      => [
            'Take STEM with strong Biology and Chemistry subjects.',
            'Join science fairs or investigatory projects and practice writing simple research reports.',
            'Read science articles or watch documentaries about life sciences.',
        ],
        'advanceStudy'    => [
            'MS / PhD in Biology or specialized fields (microbiology, ecology, genetics).',
            'Medical school or other health-related degrees if you follow the pre-med path.',
        ],
        'guidance'        => [
            'Biology involves both memorization and understanding processes; review regularly.',
            'Lab work requires patience and careful documentation.',
        ],
    ],
    [
        'db_id'           => 6,
        'slug'            => 'nursing',
        'name'            => 'BS Nursing',
        'strandTag'       => 'STEM',
        'bestStrands'     => ['STEM'],
        'shortDescription'=> 'Patient care, health promotion, and clinical practice.',
        'requiredSkills'  => ['Science', 'Empathy', 'Stress Management'],
        'careerPaths'     => ['Registered Nurse', 'Clinical Instructor', 'Nurse Overseas'],
        'stepByStep'      => [
            'Choose STEM and focus on Biology and basic health topics.',
            'Join health-related outreach or Red Cross youth programs if available.',
            'Research nursing schools, hospital affiliations, and board exam performance.',
        ],
        'advanceStudy'    => [
            'Master’s in Nursing (e.g., Community Health, Nursing Administration).',
            'Short courses in dialysis, ICU/ER care, or international requirements.',
        ],
        'guidance'        => [
            'Nursing can be physically and emotionally demanding; self-care is important.',
            'Expect shifting schedules, including nights and holidays.',
        ],
    ],
    [
        'db_id'           => 7,
        'slug'            => 'computer_science',
        'name'            => 'BS Computer Science',
        'strandTag'       => 'STEM / TVL-ICT',
        'bestStrands'     => ['STEM', 'TVL-ICT'],
        'shortDescription'=> 'Study of computation, algorithms, and software development.',
        'requiredSkills'  => ['Logic', 'Problem-Solving', 'Programming'],
        'careerPaths'     => ['Software Engineer', 'Game Developer', 'Data Scientist'],
        'stepByStep'      => [
            'Take STEM or TVL-ICT and strengthen Math and ICT subjects.',
            'Learn a beginner-friendly language (Python, JavaScript) and build small projects.',
            'Join coding or robotics clubs and try online programming challenges.',
        ],
        'advanceStudy'    => [
            'MS in Computer Science or Software Engineering.',
            'Specializations in AI, Data Science, or Cybersecurity.',
        ],
        'guidance'        => [
            'Debugging is normal; patience and consistency matter more than being “naturally good”.',
            'Build a portfolio on GitHub or similar platforms to show your projects.',
        ],
    ],

    /* ---------- ABM ---------- */
    [
        'db_id'           => 8,
        'slug'            => 'accountancy',
        'name'            => 'BS Accountancy',
        'strandTag'       => 'ABM',
        'bestStrands'     => ['ABM'],
        'shortDescription'=> 'Focus on financial reporting, auditing, and business finance.',
        'requiredSkills'  => ['Math', 'Attention to Detail', 'Analysis'],
        'careerPaths'     => ['Certified Public Accountant', 'Auditor', 'Finance Analyst'],
        'stepByStep'      => [
            'Choose ABM and focus on accounting, business math, and economics subjects.',
            'Practice bookkeeping basics: journal entries, ledgers, and financial statements.',
            'Research BS Accountancy schools and their CPA board passing rates.',
        ],
        'advanceStudy'    => [
            'Master’s in Accountancy or Finance.',
            'Certifications such as CPA, CMA, CFA, or CIA.',
        ],
        'guidance'        => [
            'Accountancy is detail-heavy and requires disciplined daily study.',
            'Integrity is essential when dealing with money and financial records.',
        ],
    ],
    [
        'db_id'           => 9,
        'slug'            => 'business_admin',
        'name'            => 'BS Business Administration',
        'strandTag'       => 'ABM',
        'bestStrands'     => ['ABM'],
        'shortDescription'=> 'Broad business course covering management, marketing, and operations.',
        'requiredSkills'  => ['Leadership', 'Decision-Making', 'Communication'],
        'careerPaths'     => ['Business Manager', 'Operations Supervisor', 'Corporate Professional'],
        'stepByStep'      => [
            'Take ABM and join entrepreneurship or business clubs.',
            'Observe how real businesses handle pricing, marketing, and customers.',
            'During college, choose a major that fits your strengths (Marketing, HR, Finance, etc.).',
        ],
        'advanceStudy'    => [
            'MBA or Master’s with specialization in Marketing, HR, or Operations.',
        ],
        'guidance'        => [
            'Business is people-oriented—networking and communication skills matter a lot.',
            'Be open to starting in entry-level roles to build experience.',
        ],
    ],
    [
        'db_id'           => 10,
        'slug'            => 'management_accounting',
        'name'            => 'BS Management Accounting',
        'strandTag'       => 'ABM',
        'bestStrands'     => ['ABM'],
        'shortDescription'=> 'Uses accounting information to help managers plan and control operations.',
        'requiredSkills'  => ['Math', 'Analysis', 'Problem-Solving'],
        'careerPaths'     => ['Management Accountant', 'Cost Analyst', 'Business Analyst'],
        'stepByStep'      => [
            'Take ABM and focus on both accounting and business management subjects.',
            'Practice solving costing and budgeting problems.',
        ],
        'advanceStudy'    => [
            'Certifications such as CMA.',
            'MBA or Master’s in Finance/Management.',
        ],
        'guidance'        => [
            'You will help managers make decisions using numbers and reports.',
            'Strong Excel and spreadsheet skills are very useful here.',
        ],
    ],
    [
        'db_id'           => 11,
        'slug'            => 'entrepreneurship',
        'name'            => 'BS Entrepreneurship',
        'strandTag'       => 'ABM',
        'bestStrands'     => ['ABM'],
        'shortDescription'=> 'Prepares you to start and manage your own business.',
        'requiredSkills'  => ['Creativity', 'Risk-Taking', 'Planning'],
        'careerPaths'     => ['Business Owner', 'Startup Founder', 'Business Consultant'],
        'stepByStep'      => [
            'Choose ABM and try small buy-and-sell or online selling projects.',
            'Identify problems in your community that a business idea could solve.',
        ],
        'advanceStudy'    => [
            'Short courses in digital marketing, product design, or e-commerce.',
        ],
        'guidance'        => [
            'Expect risk and possible failure; the goal is to learn and try again.',
            'Money management discipline is as important as creativity.',
        ],
    ],
    [
        'db_id'           => 12,
        'slug'            => 'marketing_management',
        'name'            => 'BSBA Major in Marketing Management',
        'strandTag'       => 'ABM',
        'bestStrands'     => ['ABM'],
        'shortDescription'=> 'Study of branding, advertising, and customer behavior.',
        'requiredSkills'  => ['Creativity', 'Communication', 'Customer Insight'],
        'careerPaths'     => ['Marketing Officer', 'Brand Manager', 'Social Media Manager'],
        'stepByStep'      => [
            'Take ABM and study marketing and economics seriously.',
            'Practice creating posters or simple online campaigns for school events.',
        ],
        'advanceStudy'    => [
            'Master’s in Marketing or Integrated Marketing Communications.',
            'Short courses in digital marketing, SEO, and content creation.',
        ],
        'guidance'        => [
            'Modern marketing is data-driven; be comfortable reading metrics.',
            'You’ll likely work with tight deadlines and campaign launches.',
        ],
    ],
    [
        'db_id'           => 13,
        'slug'            => 'financial_management',
        'name'            => 'BSBA Major in Financial Management',
        'strandTag'       => 'ABM',
        'bestStrands'     => ['ABM'],
        'shortDescription'=> 'Focuses on investment, banking, and corporate finance.',
        'requiredSkills'  => ['Math', 'Analysis', 'Risk Assessment'],
        'careerPaths'     => ['Financial Analyst', 'Bank Officer', 'Investment Specialist'],
        'stepByStep'      => [
            'Take ABM and focus on accounting and business math.',
            'Learn the basics of interest, loans, and investments.',
        ],
        'advanceStudy'    => [
            'Certifications like CFA.',
            'Master’s in Finance, Economics, or Business Administration.',
        ],
        'guidance'        => [
            'Accuracy and ethics are critical when handling money decisions.',
            'Stay updated on economic news and market trends.',
        ],
    ],

    /* ---------- HUMSS & GAS ---------- */
    [
        'db_id'           => 14,
        'slug'            => 'communication',
        'name'            => 'BA Communication',
        'strandTag'       => 'HUMSS',
        'bestStrands'     => ['HUMSS'],
        'shortDescription'=> 'Media, broadcasting, public relations, and storytelling.',
        'requiredSkills'  => ['Writing', 'Public Speaking', 'Creativity'],
        'careerPaths'     => ['Broadcast Journalist', 'Content Creator', 'PR Specialist'],
        'stepByStep'      => [
            'Take HUMSS and join school paper, debate club, or radio/theater groups.',
            'Try making simple videos, blogs, or social media content.',
        ],
        'advanceStudy'    => [
            'MA in Communication, Journalism, or Media Studies.',
            'Short courses in copywriting, media production, and social media management.',
        ],
        'guidance'        => [
            'Be open to feedback; revising is part of being a communicator.',
            'Avoid spreading misinformation—learn ethical standards in media.',
        ],
    ],
    [
        'db_id'           => 15,
        'slug'            => 'political_science',
        'name'            => 'BA Political Science',
        'strandTag'       => 'HUMSS',
        'bestStrands'     => ['HUMSS'],
        'shortDescription'=> 'Study of government, politics, and public policy.',
        'requiredSkills'  => ['Critical Thinking', 'Research', 'Communication'],
        'careerPaths'     => ['Policy Analyst', 'Public Servant', 'Pre-Law Student'],
        'stepByStep'      => [
            'Take HUMSS and stay updated on history and current events.',
            'Join debate or student government to practice leadership and argumentation.',
        ],
        'advanceStudy'    => [
            'Law school (Juris Doctor).',
            'Master’s in Political Science, International Relations, or Public Administration.',
        ],
        'guidance'        => [
            'Politics involves dealing with opposing views; learn respectful debate.',
            'Strong writing and research skills are core for this path.',
        ],
    ],
    [
        'db_id'           => 16,
        'slug'            => 'psychology',
        'name'            => 'BA/BS Psychology',
        'strandTag'       => 'HUMSS / GAS',
        'bestStrands'     => ['HUMSS', 'GAS'],
        'shortDescription'=> 'Study of human behavior and mental processes.',
        'requiredSkills'  => ['Empathy', 'Observation', 'Research'],
        'careerPaths'     => ['Guidance Counselor (with grad school)', 'HR Practitioner', 'Psychologist (with grad school)'],
        'stepByStep'      => [
            'Take HUMSS or GAS and focus on social science subjects.',
            'Read basic psychology books or reliable articles.',
        ],
        'advanceStudy'    => [
            'MA / MS in Psychology or Counseling.',
            'Doctorate in Clinical, Educational, or Industrial/Organizational Psychology.',
        ],
        'guidance'        => [
            'Professional practice usually requires graduate studies and licensure.',
            'Develop emotional resilience and healthy boundaries.',
        ],
    ],
    [
        'db_id'           => 17,
        'slug'            => 'english_studies',
        'name'            => 'BA English',
        'strandTag'       => 'HUMSS',
        'bestStrands'     => ['HUMSS'],
        'shortDescription'=> 'Advanced study of English language and literature.',
        'requiredSkills'  => ['Writing', 'Reading Comprehension', 'Critical Thinking'],
        'careerPaths'     => ['Writer', 'Editor', 'Teacher (with education units)'],
        'stepByStep'      => [
            'Take HUMSS and read a wide range of literature.',
            'Join the school paper or writing contests to practice your skills.',
        ],
        'advanceStudy'    => [
            'Master’s in English, Literature, or Creative Writing.',
            'Education units and LET review for teaching roles.',
        ],
        'guidance'        => [
            'Be ready for a lot of reading and rewriting.',
            'Your writing portfolio is important for opportunities later.',
        ],
    ],
    [
        'db_id'           => 18,
        'slug'            => 'philosophy',
        'name'            => 'BA Philosophy',
        'strandTag'       => 'HUMSS',
        'bestStrands'     => ['HUMSS'],
        'shortDescription'=> 'Explores big questions about existence, morality, and knowledge.',
        'requiredSkills'  => ['Critical Thinking', 'Logic', 'Reflection'],
        'careerPaths'     => ['Educator', 'Pre-Law Student', 'Researcher'],
        'stepByStep'      => [
            'Take HUMSS and develop strong reading comprehension and essay writing.',
            'Practice writing clear, logical arguments on different topics.',
        ],
        'advanceStudy'    => [
            'Master’s or Doctorate in Philosophy or Theology.',
            'Law or related graduate programs.',
        ],
        'guidance'        => [
            'Philosophy builds thinking skills that can apply to many careers.',
            'Expect heavy reading loads and deep discussions.',
        ],
    ],
    [
        'db_id'           => 19,
        'slug'            => 'education_social_studies',
        'name'            => 'BSEd Major in Social Studies',
        'strandTag'       => 'HUMSS / GAS',
        'bestStrands'     => ['HUMSS', 'GAS'],
        'shortDescription'=> 'Prepares you to teach Araling Panlipunan / Social Studies in secondary school.',
        'requiredSkills'  => ['Teaching', 'Communication', 'Patience'],
        'careerPaths'     => ['Secondary Social Studies Teacher', 'Instructional Designer'],
        'stepByStep'      => [
            'Take HUMSS or GAS and focus on history and social science subjects.',
            'Practice tutoring classmates or younger students.',
        ],
        'advanceStudy'    => [
            'Master’s in Education or Social Studies Education.',
        ],
        'guidance'        => [
            'Teaching requires classroom management and empathy for learners.',
            'Prepare for the LET with early, consistent review.',
        ],
    ],
    [
        'db_id'           => 20,
        'slug'            => 'education_english',
        'name'            => 'BSEd Major in English',
        'strandTag'       => 'HUMSS / GAS',
        'bestStrands'     => ['HUMSS', 'GAS'],
        'shortDescription'=> 'Prepares you to teach English language and literature in secondary school.',
        'requiredSkills'  => ['English Proficiency', 'Teaching', 'Creativity'],
        'careerPaths'     => ['Secondary English Teacher', 'Content Developer'],
        'stepByStep'      => [
            'Take HUMSS or GAS and build strong English reading and speaking skills.',
            'Join school paper, theater or debate club for practice.',
        ],
        'advanceStudy'    => [
            'Master’s in English Education or Language Teaching.',
        ],
        'guidance'        => [
            'Expect lesson preparation and grading outside class hours.',
            'Good teachers encourage students instead of embarrassing them for mistakes.',
        ],
    ],
    [
        'db_id'           => 21,
        'slug'            => 'criminology',
        'name'            => 'BS Criminology',
        'strandTag'       => 'GAS',
        'bestStrands'     => ['GAS'],
        'shortDescription'=> 'Study of crime, law enforcement, and the criminal justice system.',
        'requiredSkills'  => ['Discipline', 'Physical Fitness', 'Observation'],
        'careerPaths'     => ['Police Officer', 'Criminologist', 'Investigator'],
        'stepByStep'      => [
            'Choose GAS and stay updated on laws and current events.',
            'Maintain good physical fitness and discipline.',
        ],
        'advanceStudy'    => [
            'Master’s in Criminology or Criminal Justice.',
        ],
        'guidance'        => [
            'Integrity and discipline are core values in this field.',
            'Work can be stressful and sometimes dangerous; think about your risk tolerance.',
        ],
    ],
    [
        'db_id'           => 22,
        'slug'            => 'education_elementary',
        'name'            => 'BEEd (Elementary Education)',
        'strandTag'       => 'GAS',
        'bestStrands'     => ['GAS'],
        'shortDescription'=> 'Prepares you to teach at the elementary level across multiple subjects.',
        'requiredSkills'  => ['Patience', 'Creativity', 'Multitasking'],
        'careerPaths'     => ['Elementary Teacher', 'Grade-Level Coordinator'],
        'stepByStep'      => [
            'Take GAS and build strong foundations across major subjects.',
            'Volunteer with children (tutoring, church, community programs).',
        ],
        'advanceStudy'    => [
            'Master’s in Elementary or Early Childhood Education.',
        ],
        'guidance'        => [
            'Young learners need energetic and patient teachers.',
            'Expect prep work (materials, grading) outside classroom hours.',
        ],
    ],
    [
        'db_id'           => 23,
        'slug'            => 'education_secondary',
        'name'            => 'BSEd (Secondary Education - General)',
        'strandTag'       => 'GAS',
        'bestStrands'     => ['GAS'],
        'shortDescription'=> 'Prepares you to teach specific subjects in junior or senior high school.',
        'requiredSkills'  => ['Subject Mastery', 'Classroom Management', 'Communication'],
        'careerPaths'     => ['Secondary Teacher', 'Club Moderator'],
        'stepByStep'      => [
            'Take GAS and focus on the subject you want to teach (Math, Science, English, etc.).',
            'Tutor younger students or peers to practice teaching.',
        ],
        'advanceStudy'    => [
            'Master’s in Education or in your major subject.',
        ],
        'guidance'        => [
            'Teenagers need guidance and respect—relationship building is important.',
            'Expect extra duties like coaching contests or advising clubs.',
        ],
    ],
    [
        'db_id'           => 24,
        'slug'            => 'liberal_arts',
        'name'            => 'BA Liberal Arts (Various Majors)',
        'strandTag'       => 'GAS / HUMSS',
        'bestStrands'     => ['GAS', 'HUMSS'],
        'shortDescription'=> 'Flexible programs in humanities and social sciences.',
        'requiredSkills'  => ['Critical Thinking', 'Writing', 'Adaptability'],
        'careerPaths'     => ['Writer', 'Researcher', 'Corporate Professional'],
        'stepByStep'      => [
            'Take GAS or HUMSS and explore courses in languages, humanities, and social sciences.',
            'Build strong reading and writing habits.',
        ],
        'advanceStudy'    => [
            'Master’s in your chosen major (e.g., Sociology, History, Literature).',
        ],
        'guidance'        => [
            'Career path depends on how you mix your skills, experience, and interests.',
            'Internships and networking are very important.',
        ],
    ],
    [
        'db_id'           => 25,
        'slug'            => 'social_work',
        'name'            => 'BS Social Work',
        'strandTag'       => 'GAS / HUMSS',
        'bestStrands'     => ['GAS', 'HUMSS'],
        'shortDescription'=> 'Helps individuals and communities access services and cope with challenges.',
        'requiredSkills'  => ['Empathy', 'Communication', 'Advocacy'],
        'careerPaths'     => ['Registered Social Worker', 'Community Organizer', 'NGO Worker'],
        'stepByStep'      => [
            'Take GAS or HUMSS and be active in outreach or community programs.',
            'Learn about basic welfare laws and social services in your area.',
        ],
        'advanceStudy'    => [
            'Master’s in Social Work or Community Development.',
        ],
        'guidance'        => [
            'Work can be emotionally heavy; self-care and supervision are important.',
            'You will often coordinate with government agencies and NGOs.',
        ],
    ],

    /* ---------- TVL – ICT ---------- */
    [
        'db_id'           => 26,
        'slug'            => 'information_technology',
        'name'            => 'BS Information Technology',
        'strandTag'       => 'TVL-ICT / STEM',
        'bestStrands'     => ['TVL-ICT', 'STEM'],
        'shortDescription'=> 'Application of computing technology to solve real-world problems.',
        'requiredSkills'  => ['Technical Skills', 'Problem-Solving', 'Troubleshooting'],
        'careerPaths'     => ['IT Support Specialist', 'Network Administrator', 'System Administrator'],
        'stepByStep'      => [
            'Take TVL-ICT or STEM and learn basic hardware, networking, and troubleshooting.',
            'Practice setting up simple networks or fixing basic computer issues.',
        ],
        'advanceStudy'    => [
            'Certifications like CompTIA, Cisco (CCNA), or Microsoft.',
        ],
        'guidance'        => [
            'You’ll often help non-technical users, so patience is key.',
            'Some IT roles require being on-call for system issues.',
        ],
    ],
    [
        'db_id'           => 27,
        'slug'            => 'information_systems',
        'name'            => 'BS Information Systems',
        'strandTag'       => 'TVL-ICT / ABM',
        'bestStrands'     => ['TVL-ICT', 'ABM'],
        'shortDescription'=> 'Bridges business and technology by designing information systems.',
        'requiredSkills'  => ['Tech', 'Business Analysis', 'Communication'],
        'careerPaths'     => ['Systems Analyst', 'Business Analyst', 'IT Project Coordinator'],
        'stepByStep'      => [
            'Take TVL-ICT or ABM and learn basic coding and business processes.',
            'Map simple workflows like enrollment or ordering systems.',
        ],
        'advanceStudy'    => [
            'Master’s in Information Systems or Business Analytics.',
        ],
        'guidance'        => [
            'You often act as a translator between business people and programmers.',
            'Documentation and communication skills are very important.',
        ],
    ],
    [
        'db_id'           => 28,
        'slug'            => 'multimedia_arts',
        'name'            => 'BS Multimedia Arts',
        'strandTag'       => 'TVL-ICT',
        'bestStrands'     => ['TVL-ICT'],
        'shortDescription'=> 'Digital art, animation, and multimedia production.',
        'requiredSkills'  => ['Creativity', 'Design', 'Digital Tools'],
        'careerPaths'     => ['Graphic Designer', 'Animator', 'Multimedia Artist'],
        'stepByStep'      => [
            'Take TVL-ICT with animation or design subjects if possible.',
            'Practice drawing, storyboarding, and using basic editing/graphics software.',
        ],
        'advanceStudy'    => [
            'Short courses in animation, game art, or VFX.',
        ],
        'guidance'        => [
            'Your portfolio matters more than grades in this field.',
            'Expect revisions and feedback from clients or supervisors.',
        ],
    ],
    [
        'db_id'           => 29,
        'slug'            => 'computer_engineering',
        'name'            => 'BS Computer Engineering',
        'strandTag'       => 'TVL-ICT / STEM',
        'bestStrands'     => ['TVL-ICT', 'STEM'],
        'shortDescription'=> 'Combines hardware and software to design computer-based systems.',
        'requiredSkills'  => ['Math', 'Electronics', 'Programming'],
        'careerPaths'     => ['Computer Engineer', 'Embedded Systems Developer', 'Hardware Engineer'],
        'stepByStep'      => [
            'Take TVL-ICT or STEM with strong Math and basic electronics.',
            'Experiment with microcontrollers or small electronics projects if available.',
        ],
        'advanceStudy'    => [
            'MS in Computer Engineering, Embedded Systems, or related fields.',
        ],
        'guidance'        => [
            'Expect challenging Math and lab-heavy subjects.',
            'Curiosity about both gadgets and code will help you enjoy this course.',
        ],
    ],
    [
        'db_id'           => 30,
        'slug'            => 'web_animation_diploma',
        'name'            => 'Diploma / Cert. in Web Dev or Animation',
        'strandTag'       => 'TVL-ICT',
        'bestStrands'     => ['TVL-ICT'],
        'shortDescription'=> 'Short, skills-focused program in web development or animation.',
        'requiredSkills'  => ['Technical Skills', 'Design', 'Problem-Solving'],
        'careerPaths'     => ['Junior Web Developer', 'Junior Animator', 'Freelancer'],
        'stepByStep'      => [
            'Take TVL-ICT with web or animation specialization if available.',
            'Practice building simple websites or short animation clips.',
        ],
        'advanceStudy'    => [
            'Can lead to BS IT, BS CS, or BS Multimedia Arts later.',
        ],
        'guidance'        => [
            'Portfolio and skills matter more than degree length here.',
            'Freelance work requires self-discipline and time management.',
        ],
    ],
];

/* ----- helper: map id -> full course ----- */
function findCourseById(array $courses, int $id): ?array {
    foreach ($courses as $c) {
        if ((int)$c['db_id'] === $id) {
            return $c;
        }
    }
    return null;
}

/* ----- Build list of saved courses with full data ----- */
$savedCourses = [];
foreach ($savedRaw as $row) {
    $c = findCourseById($courses, $row['course_id']);
    if ($c) {
        $c['saved_at'] = $row['saved_at'];
        $savedCourses[] = $c;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Saved Courses</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        maroon: '#800000',
                        'maroon-light': '#a00000',
                        'maroon-dark': '#600000'
                    },
                    fontFamily: { sans: ['Poppins', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f9fafb; }
    </style>
</head>
<body>
    <!-- Details modal -->
    <div id="details-modal" class="fixed inset-0 bg-black/40 z-40 items-center justify-center hidden">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col">
            <div class="flex items-center justify-between px-6 py-4 bg-maroon text-white">
                <div>
                    <h2 id="modal-title" class="text-xl font-bold"></h2>
                    <p id="modal-strand" class="text-xs text-white/80 mt-1"></p>
                </div>
                <button onclick="closeDetails()" class="p-2 rounded-full hover:bg-white/10">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="flex flex-1 overflow-hidden">
                <div class="w-48 bg-gray-50 border-r px-4 py-4 space-y-2 text-sm">
                    <button data-section="overview" class="modal-tab w-full text-left px-3 py-2 rounded-lg bg-maroon text-white font-semibold text-xs flex items-center space-x-2">
                        <i data-lucide="book-open" class="w-4 h-4"></i><span>Overview</span>
                    </button>
                    <button data-section="steps" class="modal-tab w-full text-left px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700 text-xs flex items-center space-x-2">
                        <i data-lucide="map" class="w-4 h-4"></i><span>Step-by-Step</span>
                    </button>
                    <button data-section="advance" class="modal-tab w-full text-left px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700 text-xs flex items-center space-x-2">
                        <i data-lucide="graduation-cap" class="w-4 h-4"></i><span>Advance Study</span>
                    </button>
                    <button data-section="guidance" class="modal-tab w-full text-left px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700 text-xs flex items-center space-x-2">
                        <i data-lucide="lightbulb" class="w-4 h-4"></i><span>Guidance</span>
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto px-6 py-6 text-sm">
                    <div id="section-overview">
                        <h3 class="font-semibold text-gray-900 mb-2">Course Description</h3>
                        <p id="modal-description" class="text-gray-700 mb-4"></p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <h4 class="text-xs font-semibold text-gray-500 mb-1">Best Aligned Strands</h4>
                                <div id="modal-best-strands" class="flex flex-wrap gap-2 text-xs"></div>
                            </div>
                            <div>
                                <h4 class="text-xs font-semibold text-gray-500 mb-1">Required Skills</h4>
                                <div id="modal-skills" class="flex flex-wrap gap-2 text-xs"></div>
                            </div>
                        </div>

                        <div class="mt-6">
                            <h4 class="text-xs font-semibold text-gray-500 mb-1">Potential Career Paths</h4>
                            <ul id="modal-careers" class="list-disc list-inside text-gray-700 text-sm space-y-1"></ul>
                        </div>
                    </div>

                    <div id="section-steps" class="hidden">
                        <h3 class="font-semibold text-gray-900 mb-3">Suggested Path</h3>
                        <ol id="modal-steps" class="list-decimal list-inside space-y-2 text-gray-700"></ol>
                    </div>

                    <div id="section-advance" class="hidden">
                        <h3 class="font-semibold text-gray-900 mb-3">Advance Study Options</h3>
                        <ul id="modal-advance" class="list-disc list-inside space-y-2 text-gray-700"></ul>
                    </div>

                    <div id="section-guidance" class="hidden">
                        <h3 class="font-semibold text-gray-900 mb-3">Additional Guidance</h3>
                        <ul id="modal-guidance" class="list-disc list-inside space-y-2 text-gray-700"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="navbar-container"></div>

    <main class="max-w-7xl mx-auto px-4 py-10">
        <h1 class="text-3xl font-bold text-gray-900 mb-2 flex items-center">
            <i data-lucide="bookmark" class="w-7 h-7 text-maroon mr-3"></i>
            Saved Courses
        </h1>
        <p class="text-sm text-gray-500 mb-8">
            These are the courses you bookmarked from your recommendations.
        </p>

        <?php if (empty($savedCourses)): ?>
            <div class="bg-white border border-dashed border-gray-300 rounded-2xl p-10 text-center">
                <p class="text-gray-600 mb-4">
                    You haven’t saved any courses yet. Go to the recommendations page and tap the bookmark icon on a course.
                </p>
                <a href="recomendation.php" class="inline-flex items-center px-5 py-3 bg-maroon text-white text-sm font-semibold rounded-full hover:bg-maroon-dark">
                    <i data-lucide="sparkles" class="w-4 h-4 mr-2"></i> View Recommendations
                </a>
            </div>
        <?php else: ?>
            <div id="saved-list" class="space-y-4">
                <?php foreach ($savedCourses as $course): ?>
                    <div class="saved-card bg-white rounded-2xl shadow-sm border border-gray-200 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 mb-1"><?= htmlspecialchars($course['strandTag']) ?></p>
                            <h2 class="text-xl font-bold text-gray-900 mb-1"><?= htmlspecialchars($course['name']) ?></h2>
                            <p class="text-sm text-gray-600 mb-1">
                                <?= htmlspecialchars($course['shortDescription']) ?>
                            </p>
                            <?php if (!empty($course['saved_at'])): ?>
                                <p class="text-[11px] text-gray-400">
                                    Saved on <?= htmlspecialchars($course['saved_at']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-3 md:flex-col md:items-end">
                            <button
                                type="button"
                                class="inline-flex items-center justify-center px-4 py-2 border border-maroon text-maroon font-semibold text-sm rounded-full hover:bg-maroon hover:text-white transition-colors"
                                data-course-slug="<?= htmlspecialchars($course['slug']) ?>">
                                View Details <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50 rounded-full"
                                onclick="removeSaved(<?= (int)$course['db_id'] ?>, this)">
                                <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Remove
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        const CURRENT_USER_NAME = "<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>";
        const SMARTCHOICE_COURSES = <?= json_encode($courses, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        /* ------------ Navbar ------------ */
        function renderNavbar() {
            const nav = document.getElementById('navbar-container');
            if (!nav) return;

            nav.innerHTML = `
                <nav class="bg-maroon text-white sticky top-0 z-30 shadow-md">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex justify-between h-16 items-center">
                            <div class="flex items-center cursor-pointer" onclick="window.location.href='home.php'">
                                <div class="bg-white p-1 rounded-full mr-2">
                                    <i data-lucide="graduation-cap" class="h-6 w-6 text-maroon"></i>
                                </div>
                                <div>
                                    <h1 class="font-bold text-lg leading-tight">SmartChoice</h1>
                                    <p class="text-xs font-light tracking-wider opacity-90">St. Anthony’s College</p>
                                </div>
                            </div>
                            <div class="hidden md:flex space-x-8 items-center">
                                <a href="home.php" class="text-sm font-medium hover:text-white/80">Home</a>
                                <a href="assessment.php" class="text-sm font-medium hover:text-white/80">Assessment</a>
                                <a href="recomendation.php" class="text-sm font-medium hover:text-white/80">Recommendations</a>
                                <a href="saved.php" class="text-sm font-medium hover:text-white/80 border-b-2 border-white">Saved</a>
                                <div class="relative ml-4">
                                    <button onclick="toggleDropdown(event)" class="profile-btn flex items-center space-x-2 focus:outline-none text-white">
                                        <i data-lucide="user" class="h-5 h-5"></i>
                                        <span class="text-sm font-medium">${CURRENT_USER_NAME}</span>
                                    </button>
                                    <div id="profile-dropdown" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 text-gray-800 hidden border z-50">
                                        <a href="settings.php" class="block px-4 py-2 text-sm hover:bg-gray-100 flex items-center">
                                            <i data-lucide="settings" class="w-4 h-4 mr-2"></i> Settings
                                        </a>
                                        <a href="logout.php" class="block px-4 py-2 text-sm hover:bg-gray-100 text-red-600 flex items-center">
                                            <i data-lucide="log-out" class="w-4 h-4 mr-2"></i> Logout
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </nav>
            `;
            lucide.createIcons();
        }

        function toggleDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('profile-dropdown');
            if (dropdown) dropdown.classList.toggle('hidden');
        }

        document.addEventListener('click', function (event) {
            const dropdown = document.getElementById('profile-dropdown');
            if (dropdown && !dropdown.classList.contains('hidden')) {
                if (!event.target.closest('#profile-dropdown')) {
                    dropdown.classList.add('hidden');
                }
            }
        });

        /* ------------ Modal logic ------------ */
        function openDetails(slug) {
            const course = SMARTCHOICE_COURSES.find(c => c.slug === slug);
            if (!course) return;

            document.getElementById('modal-title').innerText = course.name;
            document.getElementById('modal-strand').innerText = course.strandTag;
            document.getElementById('modal-description').innerText = course.shortDescription;

            const bs = document.getElementById('modal-best-strands');
            bs.innerHTML = '';
            (course.bestStrands || []).forEach(s => {
                const span = document.createElement('span');
                span.className = 'inline-flex px-3 py-1 rounded-full bg-blue-50 text-blue-700';
                span.textContent = s;
                bs.appendChild(span);
            });

            const skills = document.getElementById('modal-skills');
            skills.innerHTML = '';
            (course.requiredSkills || []).forEach(s => {
                const span = document.createElement('span');
                span.className = 'inline-flex px-3 py-1 rounded-full bg-green-50 text-green-700';
                span.textContent = s;
                skills.appendChild(span);
            });

            const careers = document.getElementById('modal-careers');
            careers.innerHTML = '';
            (course.careerPaths || []).forEach(c => {
                const li = document.createElement('li');
                li.textContent = c;
                careers.appendChild(li);
            });

            const stepsEl = document.getElementById('modal-steps');
            stepsEl.innerHTML = '';
            (course.stepByStep || []).forEach(s => {
                const li = document.createElement('li');
                li.textContent = s;
                stepsEl.appendChild(li);
            });

            const advEl = document.getElementById('modal-advance');
            advEl.innerHTML = '';
            (course.advanceStudy || []).forEach(s => {
                const li = document.createElement('li');
                li.textContent = s;
                advEl.appendChild(li);
            });

            const guideEl = document.getElementById('modal-guidance');
            guideEl.innerHTML = '';
            (course.guidance || []).forEach(s => {
                const li = document.createElement('li');
                li.textContent = s;
                guideEl.appendChild(li);
            });

            // reset tab states
            document.querySelectorAll('.modal-tab').forEach(btn => {
                btn.classList.remove('bg-maroon', 'text-white');
                btn.classList.add('hover:bg-gray-100', 'text-gray-700');
            });
            document.querySelectorAll('[id^="section-"]').forEach(sec => sec.classList.add('hidden'));

            const defaultTab = document.querySelector('.modal-tab[data-section="overview"]');
            if (defaultTab) {
                defaultTab.classList.add('bg-maroon', 'text-white');
                defaultTab.classList.remove('hover:bg-gray-100', 'text-gray-700');
            }
            document.getElementById('section-overview').classList.remove('hidden');

            const modal = document.getElementById('details-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            lucide.createIcons();
        }

        function closeDetails() {
            const modal = document.getElementById('details-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        // Whole tab clickable
        document.addEventListener('click', e => {
            const tab = e.target.closest('.modal-tab');
            if (!tab) return;

            const sec = tab.getAttribute('data-section');
            document.querySelectorAll('.modal-tab').forEach(btn => {
                btn.classList.remove('bg-maroon', 'text-white');
                btn.classList.add('hover:bg-gray-100', 'text-gray-700');
            });
            tab.classList.add('bg-maroon', 'text-white');
            tab.classList.remove('hover:bg-gray-100', 'text-gray-700');

            document.querySelectorAll('[id^="section-"]').forEach(s => s.classList.add('hidden'));
            const targetSection = document.getElementById('section-' + sec);
            if (targetSection) {
                targetSection.classList.remove('hidden');
            }
        });

        /* ------------ Remove saved course ------------ */
        async function removeSaved(courseId, btn) {
            const card = btn.closest('.saved-card');
            if (!card) return;

            if (!confirm('Remove this course from your saved list?')) return;

            try {
                const res = await fetch('toggle_saved_course.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ course_id: courseId })
                });

                const text = await res.text();
                console.log('[toggle_saved_course.php raw]', text);

                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    alert('Server returned invalid response:\n\n' + text.substring(0, 200));
                    return;
                }

                if (!data.success) {
                    alert(data.message || 'Could not remove saved course.');
                    return;
                }

                card.remove();
                if (!document.querySelector('.saved-card')) {
                    const list = document.getElementById('saved-list');
                    if (list) {
                        list.innerHTML = '<p class="text-gray-500 text-sm">You have no saved courses.</p>';
                    }
                }
            } catch (err) {
                console.error(err);
                alert('Error connecting to server.');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderNavbar();
            lucide.createIcons();

            document.querySelectorAll('[data-course-slug]').forEach(btn => {
                btn.addEventListener('click', () => {
                    openDetails(btn.getAttribute('data-course-slug'));
                });
            });
        });
    </script>
</body>
</html>
