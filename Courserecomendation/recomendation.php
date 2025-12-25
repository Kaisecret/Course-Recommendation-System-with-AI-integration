<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: loginpage.php');
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Student';

/* -------- Find student + strand code -------- */
$studentId   = null;
$strandCode  = null; // e.g. STEM, ABM, HUMSS, GAS, TVL

$stmt = $conn->prepare("
    SELECT s.id, st.code AS strand_code
    FROM students s
    LEFT JOIN strands st ON s.strand_id = st.id
    WHERE s.user_id = ?
    LIMIT 1
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($studentId, $strandCode);
$stmt->fetch();
$stmt->close();

$hasAssessment  = false;
$answers        = [];
$assessmentDate = null;

/* -------- Get latest completed assessment for this student -------- */
if ($studentId) {

    // ✅ FIX: initialize variables so they are never undefined / null issues
    $answersJson = '';
    $completedAt = null;

    $stmt = $conn->prepare("
        SELECT answers_json, completed_at
        FROM assessments
        WHERE student_id = ? 
          AND status = 'completed' 
          AND answers_json IS NOT NULL
        ORDER BY completed_at DESC, id DESC
        LIMIT 1
    ");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $stmt->bind_result($answersJson, $completedAt);
    if ($stmt->fetch()) {
        $hasAssessment  = true;
        $assessmentDate = $completedAt;

        // ✅ FIX: cast to string so json_decode never receives NULL
        $decoded = json_decode((string)$answersJson, true);

        if (is_array($decoded)) {
            $answers = $decoded;
        }
    }
    $stmt->close();
}

/* -------- Saved courses (for bookmark state) -------- */
$savedCourseIds = [];
if ($studentId) {
    $stmt = $conn->prepare("SELECT course_id FROM saved_courses WHERE student_id = ?");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $savedCourseIds[] = (int)$row['course_id'];
    }
    $stmt->close();
}

/* -------- Static course definitions -------- */
/* IMPORTANT: db_id MUST be unique and shared with saved.php */
$courses = [
    /* ---------- STEM Core (from your list) ---------- */
    [
        'db_id'           => 1,
        'slug'            => 'civil_eng',
        'name'            => 'BS Civil Engineering',
        'strandTag'       => 'STEM',
        'strandCodes'     => ['STEM'],
        'shortDescription'=> 'Design, construction, and maintenance of physical and naturally built environments like roads, bridges, and buildings.',
        'bestStrands'     => ['STEM'],
        'requiredSkills'  => ['Math', 'Physics', 'Design'],
        'careerPaths'     => ['Civil Engineer', 'Urban Planner', 'Project Manager'],
        'stepByStep'      => [
            'Choose the STEM strand in SHS and focus on Math and Physics (algebra, geometry, trigonometry, and basic statistics).',
            'Join science or engineering clubs, and take part in bridge-building, robotics, or science fair projects to train your problem-solving.',
            'Practice spatial thinking by sketching simple house plans or road layouts and learning basic blueprint symbols.',
            'Try beginner tutorials on engineering drawing or CAD tools so that drafting subjects in college feel more familiar.',
            'Research universities with strong Civil Engineering programs and note their entrance requirements and cut-off grades.',
            'Prepare for college entrance exams by reviewing Math, Science, and reading comprehension regularly.',
            'In college, join student engineering organizations and attend talks on structural, transportation, and environmental engineering.',
            'Apply for internships in construction firms, consultancies, or DPWH/LGU engineering offices to experience real project sites.',
            'Plan ahead for the Civil Engineering Licensure Examination—collect and organize notes early, not just during review season.'
        ],
        'advanceStudy'    => [
            'MS in Structural, Transportation, Geotechnical, or Water Resources Engineering.',
            'MBA or Master\'s in Project Management for leadership roles in construction companies.'
        ],
        'guidance'        => [
            'Expect heavy Math and Physics; consistent study habits are more important than “natural” talent.',
            'Civil engineers often work outdoors and may visit sites in different weather conditions—be ready for fieldwork.',
            'Talk to practicing civil engineers to understand the workload, deadlines, and safety responsibilities in the profession.'
        ]
    ],
    [
        'db_id'           => 2,
        'slug'            => 'mechanical_eng',
        'name'            => 'BS Mechanical Engineering',
        'strandTag'       => 'STEM',
        'strandCodes'     => ['STEM'],
        'shortDescription'=> 'Design and maintenance of machines, engines, and mechanical systems used in factories, vehicles, and power plants.',
        'bestStrands'     => ['STEM'],
        'requiredSkills'  => ['Math', 'Physics', 'Problem-Solving'],
        'careerPaths'     => ['Mechanical Engineer', 'Plant Engineer', 'Manufacturing Engineer'],
        'stepByStep'      => [
            'Choose STEM and pay special attention to Physics topics like forces, motion, energy, and thermodynamics.',
            'Join robotics or science clubs and get used to building or repairing simple machines such as bikes, fans, or small devices.',
            'Watch videos and read about how engines, turbines, and industrial machines work to build your curiosity.',
            'Research schools that offer Mechanical Engineering and compare their board exam performance and industry partners.',
            'During college, take laboratory work seriously—hands-on experiments will make theories easier to understand.',
            'Look for internships in manufacturing plants, automotive shops, or power-related companies to see real equipment in use.'
        ],
        'advanceStudy'    => [
            'MS in Mechanical Engineering (thermal, design, mechatronics, or manufacturing).',
            'Certifications or short courses in CAD, HVAC, automotive technology, or robotics.'
        ],
        'guidance'        => [
            'Mechanical engineering can involve noisy and hot environments; check if you are comfortable with industrial settings.',
            'Strong problem-solving and patience are needed for troubleshooting machines and systems.',
            'Keep improving your computer skills—CAD and simulation tools are standard in many mechanical jobs.'
        ]
    ],
    [
        'db_id'           => 3,
        'slug'            => 'electrical_eng',
        'name'            => 'BS Electrical Engineering',
        'strandTag'       => 'STEM',
        'strandCodes'     => ['STEM'],
        'shortDescription'=> 'Design and operation of electrical systems such as power generation, distribution, and building wiring.',
        'bestStrands'     => ['STEM'],
        'requiredSkills'  => ['Math', 'Physics', 'Analysis'],
        'careerPaths'     => ['Electrical Engineer', 'Power Systems Engineer', 'Industrial Engineer'],
        'stepByStep'      => [
            'Take STEM and focus on Physics (electricity, magnetism, circuits) and advanced Math subjects.',
            'Join electronics or robotics clubs and practice building small circuits or Arduino projects if possible.',
            'Learn basic safety rules about electricity and proper handling of tools.',
            'Research universities with good Electrical Engineering programs and look at their lab facilities.',
            'In college, take notes carefully in circuit analysis, power systems, and control subjects.',
            'Seek internships in electric utilities, building contractors, or industrial plants to see electrical systems in real use.'
        ],
        'advanceStudy'    => [
            'MS in Electrical Engineering (power systems, control, or electronics).',
            'Short courses in renewable energy, solar design, or building wiring standards.'
        ],
        'guidance'        => [
            'Working with electricity requires discipline and respect for safety protocols.',
            'Attention to detail is crucial; small mistakes in wiring or calculations can have big consequences.',
            'Expect both office design work and occasional field/site work.'
        ]
    ],
    [
        'db_id'           => 4,
        'slug'            => 'architecture',
        'name'            => 'BS Architecture',
        'strandTag'       => 'STEM',
        'strandCodes'     => ['STEM'],
        'shortDescription'=> 'Planning and designing buildings and spaces that are safe, functional, and aesthetically pleasing.',
        'bestStrands'     => ['STEM'],
        'requiredSkills'  => ['Design', 'Creativity', 'Math'],
        'careerPaths'     => ['Architect', 'Urban Designer', 'Interior Space Planner'],
        'stepByStep'      => [
            'Choose STEM or a strand with strong Math and design subjects; keep your drawing and geometry skills sharp.',
            'Practice sketching houses, rooms, and streets; learn to observe how space, light, and people interact.',
            'Explore online examples of floor plans and building designs; try redrawing them in your own style.',
            'Research schools with Architecture programs and check their portfolio requirements or entrance exams.',
            'During college, build a strong portfolio of design plates and models, not just pass your subjects.',
            'Look for internships in architectural firms or construction companies to see how designs become real projects.'
        ],
        'advanceStudy'    => [
            'Master’s in Architecture, Urban Planning, or Environmental Design.',
            'Short courses in CAD/BIM software (e.g., Revit) and sustainable building design.'
        ],
        'guidance'        => [
            'Expect many sleepless nights doing plates and models—time management is critical.',
            'Architecture mixes art and engineering; you need both creativity and technical accuracy.',
            'Learn to accept critique of your designs; feedback is a normal part of the profession.'
        ]
    ],
    [
        'db_id'           => 5,
        'slug'            => 'biology',
        'name'            => 'BS Biology',
        'strandTag'       => 'STEM',
        'strandCodes'     => ['STEM'],
        'shortDescription'=> 'Study of living organisms and life processes, often used as a pre-medical or research track.',
        'bestStrands'     => ['STEM'],
        'requiredSkills'  => ['Science', 'Observation', 'Research'],
        'careerPaths'     => ['Researcher', 'Laboratory Scientist', 'Pre-med Student'],
        'stepByStep'      => [
            'Take STEM and focus on Biology and Chemistry; review topics like cells, genetics, and ecosystems regularly.',
            'Join science clubs or research fairs and practice doing simple experiments or investigatory projects.',
            'Read popular science articles or watch documentaries to widen your understanding of life sciences.',
            'Research universities with strong Biology or pre-med programs and lab facilities.',
            'During college, volunteer in research labs or environmental projects to gain real research experience.',
            'If you plan to pursue medicine, understand the additional years of study and exams required after BS Biology.'
        ],
        'advanceStudy'    => [
            'MS or PhD in Biology or related fields (microbiology, ecology, genetics).',
            'Medical school, dentistry, or allied health programs (if you choose a pre-med route).'
        ],
        'guidance'        => [
            'Biology involves memorization and understanding processes; consistent review helps more than cramming.',
            'Lab work requires patience and careful documentation of procedures and results.',
            'Be prepared for possible animal or tissue handling depending on your specialization.'
        ]
    ],
    [
        'db_id'           => 6,
        'slug'            => 'nursing',
        'name'            => 'BS Nursing',
        'strandTag'       => 'STEM',
        'strandCodes'     => ['STEM'],
        'shortDescription'=> 'Patient care, health promotion, and clinical practice in hospitals and communities.',
        'bestStrands'     => ['STEM'],
        'requiredSkills'  => ['Science', 'Empathy', 'Stress Management'],
        'careerPaths'     => ['Registered Nurse', 'Clinical Instructor', 'Nurse Overseas'],
        'stepByStep'      => [
            'Choose STEM with focus on Biology and Chemistry; understand body systems and common diseases.',
            'Join health-related outreach, Red Cross youth, or school clinic volunteering if possible.',
            'Develop good communication skills; nurses often explain procedures and comfort patients and families.',
            'Research nursing schools, their board exam performance, and hospital affiliations.',
            'Take clinical duties seriously in college—these experiences build your confidence and skill.',
            'Organize your notes early and start preparing gradually for the Nursing Licensure Examination.'
        ],
        'advanceStudy'    => [
            'Master’s in Nursing (e.g., Medical-Surgical, Community Health, Nursing Administration).',
            'Specializations such as ICU, OR, ER, Pediatrics, or Geriatric Nursing.'
        ],
        'guidance'        => [
            'Nursing can be emotionally and physically demanding; self-care is important.',
            'You will work in shifts, including nights and holidays—consider if this lifestyle fits you.',
            'Nursing offers many paths: bedside care, community health, teaching, research, or overseas practice.'
        ]
    ],
    [
        'db_id'           => 7,
        'slug'            => 'computer_science',
        'name'            => 'BS Computer Science',
        'strandTag'       => 'STEM / TVL-ICT',
        'strandCodes'     => ['STEM', 'TVL'],
        'shortDescription'=> 'Study of computation, algorithms, and software development.',
        'bestStrands'     => ['STEM', 'TVL-ICT'],
        'requiredSkills'  => ['Logic', 'Problem-Solving', 'Programming'],
        'careerPaths'     => ['Software Engineer', 'Game Developer', 'Data Scientist'],
        'stepByStep'      => [
            'Take STEM or TVL-ICT and strengthen Math, logic, and computer subjects.',
            'Start learning a beginner-friendly language (like Python or JavaScript) and build tiny projects such as calculators or mini-games.',
            'Join IT or robotics clubs and participate in hackathons or coding contests if available.',
            'Research BS Computer Science programs and compare tracks like AI, data science, and cybersecurity.',
            'In college, build a portfolio of 4–6 solid projects and publish them on GitHub or a simple portfolio site.',
            'Look for internships or freelance work to experience real-world software development and teamwork.'
        ],
        'advanceStudy'    => [
            'MS in Computer Science or Software Engineering.',
            'Specializations in AI, Data Science, or Cybersecurity.'
        ],
        'guidance'        => [
            'Debugging and errors are normal; patience and persistence matter more than being a “genius”.',
            'Explore different areas (web, games, data, mobile) before choosing a specialization.',
            'Balance screen time with rest—protect your eyes, posture, and sleep.'
        ]
    ],

    /* ---------- ABM Courses ---------- */
    [
        'db_id'           => 8,
        'slug'            => 'accountancy',
        'name'            => 'BS Accountancy',
        'strandTag'       => 'ABM',
        'strandCodes'     => ['ABM'],
        'shortDescription'=> 'Financial reporting, auditing, and business finance with a path to becoming a CPA.',
        'bestStrands'     => ['ABM'],
        'requiredSkills'  => ['Math', 'Attention to Detail', 'Analysis'],
        'careerPaths'     => ['Certified Public Accountant', 'Auditor', 'Finance Analyst'],
        'stepByStep'      => [
            'Choose ABM in SHS and focus on basic accounting, business math, and economics.',
            'Practice bookkeeping concepts: debit, credit, journal entries, and financial statements.',
            'Develop spreadsheet skills using Excel or Google Sheets (formulas, tables, simple charts).',
            'Research schools offering BS Accountancy and note their retention policies and CPA board passing rates.',
            'In college, follow a strict study schedule—accounting builds up and is hard to cram.',
            'Plan your CPA review early and choose a reputable review center when you graduate.'
        ],
        'advanceStudy'    => [
            'Master\'s in Accountancy or Finance.',
            'Professional certifications like CPA, CMA, CFA, or CIA.'
        ],
        'guidance'        => [
            'Honesty and integrity are non-negotiable in the accounting profession.',
            'Expect heavy workloads during tax season and audit periods.',
            'Good communication helps you explain complex numbers to non-accountants.'
        ]
    ],
    [
        'db_id'           => 9,
        'slug'            => 'business_admin',
        'name'            => 'BS Business Administration',
        'strandTag'       => 'ABM',
        'strandCodes'     => ['ABM'],
        'shortDescription'=> 'Broad training in management, finance, marketing, and operations for corporate or entrepreneurial careers.',
        'bestStrands'     => ['ABM'],
        'requiredSkills'  => ['Leadership', 'Decision-Making', 'Communication'],
        'careerPaths'     => ['Business Manager', 'Operations Supervisor', 'Corporate Professional'],
        'stepByStep'      => [
            'Choose ABM and build foundations in marketing, accounting, and business math.',
            'Join entrepreneurship clubs and help organize small selling events or school fairs.',
            'Observe how businesses operate—pricing, customer service, promotions—and take notes.',
            'In college, choose a major (e.g., Marketing, HR, Financial Management) that matches your strength.',
            'Look for internships in companies or LGUs to experience real office work and company culture.'
        ],
        'advanceStudy'    => [
            'MBA or specialized Master’s in Marketing, HR, or Operations.',
            'Short courses in project management, digital marketing, or HR analytics.'
        ],
        'guidance'        => [
            'Business is people-oriented—networking, negotiation, and communication are key.',
            'Be open to starting in entry-level positions; experience builds credibility.',
            'Consider if you see yourself more in corporate roles or running your own business.'
        ]
    ],
    [
        'db_id'           => 10,
        'slug'            => 'management_accounting',
        'name'            => 'BS Management Accounting',
        'strandTag'       => 'ABM',
        'strandCodes'     => ['ABM'],
        'shortDescription'=> 'Uses accounting information to help managers plan, control, and make business decisions.',
        'bestStrands'     => ['ABM'],
        'requiredSkills'  => ['Math', 'Analysis', 'Problem-Solving'],
        'careerPaths'     => ['Management Accountant', 'Cost Analyst', 'Business Analyst'],
        'stepByStep'      => [
            'Take ABM and pay attention to both accounting and business management subjects.',
            'Practice solving problems that involve budgeting, costing, and profit analysis.',
            'In college, focus on subjects like cost accounting, budgeting, and performance evaluation.',
            'Join case competitions or business simulation games to apply concepts.'
        ],
        'advanceStudy'    => [
            'Certifications such as CMA (Certified Management Accountant).',
            'Master’s in Business Administration or Finance.'
        ],
        'guidance'        => [
            'You will work closely with managers, not just handle records.',
            'Clear thinking and strong Excel skills are very valuable.',
            'Integrity is crucial because your analysis guides important business decisions.'
        ]
    ],
    [
        'db_id'           => 11,
        'slug'            => 'entrepreneurship',
        'name'            => 'BS Entrepreneurship',
        'strandTag'       => 'ABM',
        'strandCodes'     => ['ABM'],
        'shortDescription'=> 'Prepares you to start, manage, and grow your own business.',
        'bestStrands'     => ['ABM'],
        'requiredSkills'  => ['Creativity', 'Risk-Taking', 'Planning'],
        'careerPaths'     => ['Business Owner', 'Startup Founder', 'Business Consultant'],
        'stepByStep'      => [
            'Choose ABM and start small buying/selling activities to learn real-world business basics.',
            'Observe problems in your community that a product or service could solve.',
            'Develop simple business plans for school projects and ask mentors for feedback.',
            'In college, prototype and test small ventures instead of staying only in theory.',
            'Connect with local entrepreneurs and attend business or startup events.'
        ],
        'advanceStudy'    => [
            'Short courses in digital marketing, e-commerce, or product design.',
            'MBA if you later want a broader business foundation.'
        ],
        'guidance'        => [
            'Entrepreneurship has higher risk but can be very rewarding if you enjoy building things from zero.',
            'Failure of an idea is normal—learn fast and try again.',
            'Discipline in money management is as important as creativity.'
        ]
    ],
    [
        'db_id'           => 12,
        'slug'            => 'marketing_management',
        'name'            => 'BSBA Major in Marketing Management',
        'strandTag'       => 'ABM',
        'strandCodes'     => ['ABM'],
        'shortDescription'=> 'Focuses on understanding customers and promoting products and services effectively.',
        'bestStrands'     => ['ABM'],
        'requiredSkills'  => ['Creativity', 'Communication', 'Customer Insight'],
        'careerPaths'     => ['Marketing Officer', 'Brand Manager', 'Social Media Manager'],
        'stepByStep'      => [
            'Choose ABM and pay attention to basic marketing and economics subjects.',
            'Observe advertisements, social media campaigns, and brand strategies you see daily.',
            'Practice creating simple posters, captions, and promotional ideas for school events.',
            'In college, build a portfolio of campaigns, marketing plans, or social media pages you helped manage.'
        ],
        'advanceStudy'    => [
            'Master’s in Marketing or Integrated Marketing Communications.',
            'Short courses in digital marketing, SEO, and content creation.'
        ],
        'guidance'        => [
            'Marketing is data-driven now—be comfortable reading metrics and analytics.',
            'Creativity is important, but so is understanding real customer needs.',
            'You may work under tight deadlines for launches and campaigns.'
        ]
    ],
    [
        'db_id'           => 13,
        'slug'            => 'financial_management',
        'name'            => 'BSBA Major in Financial Management',
        'strandTag'       => 'ABM',
        'strandCodes'     => ['ABM'],
        'shortDescription'=> 'Focuses on investment, banking, and financial decision-making in businesses.',
        'bestStrands'     => ['ABM'],
        'requiredSkills'  => ['Math', 'Analysis', 'Risk Assessment'],
        'careerPaths'     => ['Financial Analyst', 'Bank Officer', 'Investment Specialist'],
        'stepByStep'      => [
            'Choose ABM and concentrate on accounting, economics, and business math.',
            'Learn the basics of interest, loans, and investments.',
            'In college, practice analyzing financial statements and business cases.',
            'Participate in finance or investment clubs and mock stock trading activities.'
        ],
        'advanceStudy'    => [
            'Certifications like CFA (Chartered Financial Analyst).',
            'Master’s in Finance, Economics, or Business Administration.'
        ],
        'guidance'        => [
            'Financial roles involve big responsibilities—accuracy and ethics are vital.',
            'Expect to work with spreadsheets and financial models frequently.',
            'Stay updated on economic news and market trends.'
        ]
    ],

    /* ---------- HUMSS & GAS ---------- */
    [
        'db_id'           => 14,
        'slug'            => 'communication',
        'name'            => 'BA Communication',
        'strandTag'       => 'HUMSS',
        'strandCodes'     => ['HUMSS'],
        'shortDescription'=> 'Media, broadcasting, public relations, and storytelling.',
        'bestStrands'     => ['HUMSS'],
        'requiredSkills'  => ['Writing', 'Public Speaking', 'Creativity'],
        'careerPaths'     => ['Broadcast Journalist', 'Content Creator', 'PR Specialist'],
        'stepByStep'      => [
            'Take HUMSS and join the school paper, debate, theater, or campus radio if available.',
            'Experiment with content creation—short videos, blogs, or simple podcasts.',
            'Learn basic photo, audio, and video editing using free tools.',
            'In college, volunteer to handle publicity, scripts, or hosting for school events.',
            'Build a portfolio containing your best articles, videos, or campaigns.'
        ],
        'advanceStudy'    => [
            'MA in Communication, Journalism, or Media Studies.',
            'Short courses in copywriting, social media management, and branding.'
        ],
        'guidance'        => [
            'Be open to feedback; revising your work is part of professional communication.',
            'Stay updated on ethical standards and avoid spreading misinformation.',
            'Competition in media can be high; your portfolio and skills will help you stand out.'
        ]
    ],
    [
        'db_id'           => 15,
        'slug'            => 'political_science',
        'name'            => 'BA Political Science',
        'strandTag'       => 'HUMSS',
        'strandCodes'     => ['HUMSS'],
        'shortDescription'=> 'Study of government, public policy, and political systems.',
        'bestStrands'     => ['HUMSS'],
        'requiredSkills'  => ['Critical Thinking', 'Research', 'Communication'],
        'careerPaths'     => ['Policy Analyst', 'Public Servant', 'Pre-Law Student'],
        'stepByStep'      => [
            'Take HUMSS and pay attention to social studies, history, and current events.',
            'Join debate clubs or student councils to experience leadership and advocacy.',
            'Read reliable news sources and learn to compare multiple viewpoints.',
            'In college, get involved in student government or civic organizations.',
            'If you want to take law afterwards, plan your timeline and entrance exam preparation.'
        ],
        'advanceStudy'    => [
            'Law school (Juris Doctor).',
            'Master’s in Public Administration, Political Science, or International Relations.'
        ],
        'guidance'        => [
            'Politics involves dealing with differing opinions; learn to disagree respectfully.',
            'Strong writing and research skills are essential for policy-related work.',
            'Consider if you are willing to work in environments that can be highly stressful and public.'
        ]
    ],
    [
        'db_id'           => 16,
        'slug'            => 'psychology',
        'name'            => 'BA/BS Psychology',
        'strandTag'       => 'HUMSS / GAS',
        'strandCodes'     => ['HUMSS', 'GAS'],
        'shortDescription'=> 'Study of human behavior and mental processes.',
        'bestStrands'     => ['HUMSS', 'GAS'],
        'requiredSkills'  => ['Empathy', 'Observation', 'Research'],
        'careerPaths'     => ['Guidance Counselor (with grad school)', 'HR Practitioner', 'Psychologist (with grad school)'],
        'stepByStep'      => [
            'Choose HUMSS or GAS and take social science subjects seriously.',
            'Read introductory psychology books and articles from credible sources.',
            'Practice active listening and join peer support, guidance clubs, or student leadership groups.',
            'In college, pay attention to research and statistics subjects—they are core to psychology.',
            'If you want to practice as a psychologist or counselor, plan early for the necessary Master’s or Doctorate and board exams.'
        ],
        'advanceStudy'    => [
            'MA / MS in Psychology or Counseling.',
            'Doctorate in Clinical, Educational, or Industrial/Organizational Psychology.'
        ],
        'guidance'        => [
            'Helping others also means taking care of your own mental health and boundaries.',
            'Avoid diagnosing friends casually; professional assessment has strict standards.',
            'Psychology careers often involve teamwork with teachers, doctors, or HR managers.'
        ]
    ],
    [
        'db_id'           => 17,
        'slug'            => 'english_studies',
        'name'            => 'BA English',
        'strandTag'       => 'HUMSS',
        'strandCodes'     => ['HUMSS'],
        'shortDescription'=> 'Advanced study of English language and literature.',
        'bestStrands'     => ['HUMSS'],
        'requiredSkills'  => ['Writing', 'Reading Comprehension', 'Critical Thinking'],
        'careerPaths'     => ['Writer', 'Editor', 'Teacher (with education units)'],
        'stepByStep'      => [
            'Take HUMSS and read widely—novels, essays, poems, and articles.',
            'Practice writing stories, essays, or blogs and ask teachers for feedback.',
            'Join school publications or writing contests.',
            'In college, build a portfolio of your best written works and critical essays.'
        ],
        'advanceStudy'    => [
            'Master’s in English, Literature, or Creative Writing.',
            'Education units or LET review if you want to teach.'
        ],
        'guidance'        => [
            'You may not become “just a writer”; many English graduates work in communication, education, or corporate roles.',
            'Be patient with revisions—good writing is rewritten many times.',
            'A love for reading is a big advantage in this course.'
        ]
    ],
    [
        'db_id'           => 18,
        'slug'            => 'philosophy',
        'name'            => 'BA Philosophy',
        'strandTag'       => 'HUMSS',
        'strandCodes'     => ['HUMSS'],
        'shortDescription'=> 'Explores big questions about existence, morality, and knowledge.',
        'bestStrands'     => ['HUMSS'],
        'requiredSkills'  => ['Critical Thinking', 'Logic', 'Reflection'],
        'careerPaths'     => ['Educator', 'Seminarian', 'Pre-Law Student'],
        'stepByStep'      => [
            'Take HUMSS and focus on reading comprehension and argumentation.',
            'Practice writing essays that explain your ideas clearly and logically.',
            'Join debates or philosophy clubs if available.',
            'In college, read classic and modern philosophers and participate in class discussions actively.'
        ],
        'advanceStudy'    => [
            'Master’s or Doctorate in Philosophy or related fields.',
            'Law or theology studies, depending on your chosen path.'
        ],
        'guidance'        => [
            'Philosophy trains your thinking; careers depend on how you apply this skill (teaching, law, research, etc.).',
            'Be prepared for heavy reading and writing loads.',
            'Stay respectful when discussing sensitive or personal beliefs.'
        ]
    ],
    [
        'db_id'           => 19,
        'slug'            => 'education_social_studies',
        'name'            => 'BSEd Major in Social Studies',
        'strandTag'       => 'HUMSS / GAS',
        'strandCodes'     => ['HUMSS', 'GAS'],
        'shortDescription'=> 'Prepares you to teach Araling Panlipunan or Social Studies in secondary school.',
        'bestStrands'     => ['HUMSS', 'GAS'],
        'requiredSkills'  => ['Teaching', 'Communication', 'Patience'],
        'careerPaths'     => ['Secondary Social Studies Teacher', 'Instructional Designer'],
        'stepByStep'      => [
            'Choose HUMSS or GAS and focus on history, culture, and social science subjects.',
            'Volunteer as a tutor or group leader to experience explaining lessons to others.',
            'In college, practice making lesson plans and classroom activities.',
            'Prepare for the Licensure Examination for Teachers (LET) by collecting notes early.'
        ],
        'advanceStudy'    => [
            'Master’s in Education or Social Studies Education.',
            'Specialization in curriculum development or educational leadership.'
        ],
        'guidance'        => [
            'Teaching requires both subject knowledge and classroom management skills.',
            'Patience and consistency matter when handling diverse learners.',
            'You can later move into guidance, admin, or curriculum roles with further study.'
        ]
    ],
    [
        'db_id'           => 20,
        'slug'            => 'education_english',
        'name'            => 'BSEd Major in English',
        'strandTag'       => 'HUMSS / GAS',
        'strandCodes'     => ['HUMSS', 'GAS'],
        'shortDescription'=> 'Prepares you to teach English language and literature in secondary school.',
        'bestStrands'     => ['HUMSS', 'GAS'],
        'requiredSkills'  => ['English Proficiency', 'Teaching', 'Creativity'],
        'careerPaths'     => ['Secondary English Teacher', 'Content Developer'],
        'stepByStep'      => [
            'Take HUMSS or GAS and keep practicing English speaking and writing.',
            'Join the school publication, theater, or debate club to boost communication skills.',
            'In college, focus on practicum, demo teaching, and lesson planning.',
            'Prepare early for the LET by summarizing key education concepts.'
        ],
        'advanceStudy'    => [
            'Master’s in English Education or Language Teaching.',
            'Trainings in TESOL/TEFL if you want to teach abroad.'
        ],
        'guidance'        => [
            'Teachers are role models—your attitude matters as much as your skills.',
            'Expect lesson preparation and grading outside classroom hours.',
            'Good English teachers encourage students, not embarrass them for mistakes.'
        ]
    ],
    [
        'db_id'           => 21,
        'slug'            => 'criminology',
        'name'            => 'BS Criminology',
        'strandTag'       => 'GAS',
        'strandCodes'     => ['GAS'],
        'shortDescription'=> 'Study of crime, law enforcement, and the criminal justice system.',
        'bestStrands'     => ['GAS'],
        'requiredSkills'  => ['Discipline', 'Physical Fitness', 'Observation'],
        'careerPaths'     => ['Police Officer', 'Criminologist', 'Investigator'],
        'stepByStep'      => [
            'Choose GAS and stay updated on current events and laws.',
            'Develop physical fitness through regular exercise and sports.',
            'In college, take law, forensics, and criminal justice subjects seriously.',
            'Prepare for the Criminologist Licensure Examination and any qualifying tests for law enforcement agencies.'
        ],
        'advanceStudy'    => [
            'Master’s in Criminology or Criminal Justice.',
            'Specialized trainings in forensics or security management.'
        ],
        'guidance'        => [
            'A strong sense of ethics and integrity is crucial in law enforcement.',
            'Work can be dangerous and stressful; consider your risk tolerance and values.',
            'Follow rules and procedures strictly; discipline is a core requirement.'
        ]
    ],
    [
        'db_id'           => 22,
        'slug'            => 'education_elementary',
        'name'            => 'BEEd (Elementary Education)',
        'strandTag'       => 'GAS',
        'strandCodes'     => ['GAS'],
        'shortDescription'=> 'Prepares you to teach in elementary schools, handling multiple subjects.',
        'bestStrands'     => ['GAS'],
        'requiredSkills'  => ['Patience', 'Creativity', 'Multitasking'],
        'careerPaths'     => ['Elementary Teacher', 'Grade-Level Coordinator'],
        'stepByStep'      => [
            'Choose GAS and build a solid foundation across different subjects.',
            'Volunteer with kids (tutoring, church, or community programs).',
            'In college, practice creating fun and age-appropriate activities and teaching materials.',
            'Prepare for the LET with focus on general education and professional education subjects.'
        ],
        'advanceStudy'    => [
            'Master’s in Early Childhood or Elementary Education.',
            'Specializations in reading, math, or special education.'
        ],
        'guidance'        => [
            'Young learners need patient, energetic teachers who can manage many tasks at once.',
            'Expect classroom preparation outside school hours (materials, grading, meetings).',
            'Teaching can be very fulfilling when you see students grow over time.'
        ]
    ],
    [
        'db_id'           => 23,
        'slug'            => 'education_secondary',
        'name'            => 'BSEd (Secondary Education - General)',
        'strandTag'       => 'GAS',
        'strandCodes'     => ['GAS'],
        'shortDescription'=> 'Prepares you to teach specific subjects in junior or senior high school.',
        'bestStrands'     => ['GAS'],
        'requiredSkills'  => ['Subject Mastery', 'Classroom Management', 'Communication'],
        'careerPaths'     => ['Secondary Teacher', 'Club Moderator'],
        'stepByStep'      => [
            'Choose GAS and pay attention to the subject you plan to teach (Math, Science, English, etc.).',
            'Volunteer for tutoring or mentoring younger students.',
            'In college, focus on practicum, demo teaching, and classroom management techniques.',
            'Prepare early for the LET and gather teaching materials you can reuse later.'
        ],
        'advanceStudy'    => [
            'Master’s in Education or in your major subject.',
            'Specialization in curriculum development or school leadership.'
        ],
        'guidance'        => [
            'Teenagers need both guidance and respect—relationship building is important.',
            'Expect extra work like advising clubs, coaching contests, or handling homerooms.',
            'You can later move into coordinator or principal roles with experience and further study.'
        ]
    ],
    [
        'db_id'           => 24,
        'slug'            => 'liberal_arts',
        'name'            => 'BA Liberal Arts (Various Majors)',
        'strandTag'       => 'GAS / HUMSS',
        'strandCodes'     => ['GAS', 'HUMSS'],
        'shortDescription'=> 'General arts and social sciences courses that develop broad knowledge and critical thinking.',
        'bestStrands'     => ['GAS', 'HUMSS'],
        'requiredSkills'  => ['Critical Thinking', 'Writing', 'Adaptability'],
        'careerPaths'     => ['Writer', 'Researcher', 'Corporate Professional'],
        'stepByStep'      => [
            'Choose GAS or HUMSS and explore interests in languages, social sciences, or arts.',
            'Develop strong reading and writing habits.',
            'In college, pick a major or minor that fits your interests and career goals.',
            'Use internships or part-time work to build practical experience alongside theory.'
        ],
        'advanceStudy'    => [
            'Master’s in your chosen specialization (e.g., Sociology, History, Literature).',
            'Professional degrees like Law, Education, or Public Administration.'
        ],
        'guidance'        => [
            'Liberal arts degrees are flexible; your career path depends on how you combine skills and experience.',
            'Networking and internships are especially important.',
            'Work on a strong CV and portfolio to show what you can actually do.'
        ]
    ],
    [
        'db_id'           => 25,
        'slug'            => 'social_work',
        'name'            => 'BS Social Work',
        'strandTag'       => 'GAS / HUMSS',
        'strandCodes'     => ['GAS', 'HUMSS'],
        'shortDescription'=> 'Helps individuals, families, and communities cope with challenges and access services.',
        'bestStrands'     => ['GAS', 'HUMSS'],
        'requiredSkills'  => ['Empathy', 'Communication', 'Advocacy'],
        'careerPaths'     => ['Registered Social Worker', 'Community Organizer', 'NGO Worker'],
        'stepByStep'      => [
            'Choose GAS or HUMSS and be active in community outreach or volunteering.',
            'Learn about basic laws and programs related to welfare and human rights.',
            'In college, take fieldwork seriously; real cases teach more than textbooks.',
            'Prepare for the Social Work Licensure Examination after graduation.'
        ],
        'advanceStudy'    => [
            'Master’s in Social Work, Community Development, or related fields.',
            'Special trainings in child welfare, disaster response, or mental health support.'
        ],
        'guidance'        => [
            'Social work can be emotionally heavy; self-care and supervision are important.',
            'You will often work with government agencies and NGOs—patience with bureaucracy helps.',
            'A genuine desire to help people is essential for long-term satisfaction in this field.'
        ]
    ],

    /* ---------- TVL – ICT ---------- */
    [
        'db_id'           => 26,
        'slug'            => 'information_technology',
        'name'            => 'BS Information Technology',
        'strandTag'       => 'TVL-ICT / STEM',
        'strandCodes'     => ['TVL', 'STEM'],
        'shortDescription'=> 'Focuses on application of computing in networks, hardware, and business systems.',
        'bestStrands'     => ['TVL-ICT', 'STEM'],
        'requiredSkills'  => ['Technical Skills', 'Problem-Solving', 'Troubleshooting'],
        'careerPaths'     => ['IT Support Specialist', 'Network Administrator', 'System Administrator'],
        'stepByStep'      => [
            'Take TVL-ICT or STEM and learn basic computer hardware, networking, and troubleshooting.',
            'Practice installing software, setting up small networks, and solving common PC problems.',
            'In college, focus on practical labs and certifications (e.g., networking, hardware).',
            'Look for internships in IT departments, call centers, or tech shops.'
        ],
        'advanceStudy'    => [
            'Certifications like CompTIA, Cisco (CCNA), or Microsoft.',
            'Master’s in Information Technology or related field.'
        ],
        'guidance'        => [
            'IT roles often involve helping non-technical users; patience is key.',
            'You may handle emergencies outside normal hours when systems go down.',
            'Hands-on practice is more important than memorizing definitions.'
        ]
    ],
    [
        'db_id'           => 27,
        'slug'            => 'information_systems',
        'name'            => 'BS Information Systems',
        'strandTag'       => 'TVL-ICT / ABM',
        'strandCodes'     => ['TVL', 'ABM'],
        'shortDescription'=> 'Bridges business and technology by designing information systems for organizations.',
        'bestStrands'     => ['TVL-ICT', 'ABM'],
        'requiredSkills'  => ['Tech', 'Business Analysis', 'Communication'],
        'careerPaths'     => ['Systems Analyst', 'Business Analyst', 'IT Project Coordinator'],
        'stepByStep'      => [
            'Take TVL-ICT or ABM and understand both basic coding and business processes.',
            'Practice mapping simple business workflows (e.g., enrollment, ordering).',
            'In college, work on projects that solve real problems for organizations.',
            'Aim for internships where you can help improve or document existing systems.'
        ],
        'advanceStudy'    => [
            'Master’s in Information Systems or Business Analytics.',
            'Project management certifications (e.g., Agile, PMP).'
        ],
        'guidance'        => [
            'You will often act as a “translator” between business people and programmers.',
            'Strong documentation and communication skills are essential.',
            'Curiosity about how organizations work will help you spot system improvements.'
        ]
    ],
    [
        'db_id'           => 28,
        'slug'            => 'multimedia_arts',
        'name'            => 'BS Multimedia Arts',
        'strandTag'       => 'TVL-ICT',
        'strandCodes'     => ['TVL'],
        'shortDescription'=> 'Combines art, design, and technology for graphics, animation, and digital content.',
        'bestStrands'     => ['TVL-ICT'],
        'requiredSkills'  => ['Creativity', 'Design', 'Digital Tools'],
        'careerPaths'     => ['Graphic Designer', 'Animator', 'Multimedia Artist'],
        'stepByStep'      => [
            'Take TVL-ICT with animation or graphic design subjects if available.',
            'Practice drawing, storyboarding, and using basic design or editing software.',
            'In college, build a strong portfolio of artworks, videos, and animations.',
            'Participate in contests or freelance projects to gain real client experience.'
        ],
        'advanceStudy'    => [
            'Specialized trainings in animation, VFX, or game art.',
            'Master’s or advanced courses in Design or Digital Arts.'
        ],
        'guidance'        => [
            'Your portfolio matters more than your grades in this field.',
            'Be ready for revisions and client feedback; designs often change many times.',
            'Time management is important when working on multiple creative projects.'
        ]
    ],
    [
        'db_id'           => 29,
        'slug'            => 'computer_engineering',
        'name'            => 'BS Computer Engineering',
        'strandTag'       => 'TVL-ICT / STEM',
        'strandCodes'     => ['TVL', 'STEM'],
        'shortDescription'=> 'Combines hardware and software to design computer-based systems.',
        'bestStrands'     => ['TVL-ICT', 'STEM'],
        'requiredSkills'  => ['Math', 'Electronics', 'Programming'],
        'careerPaths'     => ['Computer Engineer', 'Embedded Systems Developer', 'Hardware Engineer'],
        'stepByStep'      => [
            'Take TVL-ICT or STEM and focus on Math, Physics, and basic electronics.',
            'Learn simple programming and experiment with microcontrollers if possible.',
            'In college, take both hardware (circuits) and software subjects seriously.',
            'Work on projects combining sensors, microcontrollers, and software applications.'
        ],
        'advanceStudy'    => [
            'MS in Computer Engineering, Embedded Systems, or related fields.',
            'Specialized certifications in networking, hardware, or IoT.'
        ],
        'guidance'        => [
            'Expect challenging Math and engineering subjects.',
            'Hands-on lab work is crucial; don’t skip laboratory exercises.',
            'Curiosity about both gadgets and code will help you enjoy this course.'
        ]
    ],
    [
        'db_id'           => 30,
        'slug'            => 'web_animation_diploma',
        'name'            => 'Diploma / Certificate in Web Development or Animation',
        'strandTag'       => 'TVL-ICT',
        'strandCodes'     => ['TVL'],
        'shortDescription'=> 'Shorter program focused on practical web development or animation skills.',
        'bestStrands'     => ['TVL-ICT'],
        'requiredSkills'  => ['Technical Skills', 'Design', 'Problem-Solving'],
        'careerPaths'     => ['Junior Web Developer', 'Junior Animator', 'Freelancer'],
        'stepByStep'      => [
            'Take TVL-ICT with focus on web or animation tracks if offered.',
            'Practice regularly by cloning simple websites or animating short clips.',
            'Choose a school or training center with strong industry partners and OJT.',
            'Build an online portfolio of your projects to show to future clients or employers.'
        ],
        'advanceStudy'    => [
            'Can be a stepping stone to full BS IT, BS CS, or BS Multimedia Arts.',
            'Short upskilling courses in UI/UX, advanced animation, or frameworks.'
        ],
        'guidance'        => [
            'Skills and portfolio matter more than degree length in many web/animation roles.',
            'You may work as a freelancer—discipline and self-management become very important.',
            'Continuous learning is needed as tools and trends change quickly.'
        ]
    ],
];

/* -------- Scoring logic (same base, extended to new slugs) -------- */
function compute_score_for_course(string $slug, array $a): int {
    $fav   = isset($a['fav_subjects'])    && is_array($a['fav_subjects'])    ? $a['fav_subjects']    : [];
    $ints  = isset($a['interest_areas'])  && is_array($a['interest_areas'])  ? $a['interest_areas']  : [];
    $learn = isset($a['learning_style'])  ? (string)$a['learning_style']     : '';

    $math       = isset($a['skill_math'])          ? (int)$a['skill_math']          : 0;
    $science    = isset($a['skill_science'])       ? (int)$a['skill_science']       : 0;
    $comm       = isset($a['skill_communication']) ? (int)$a['skill_communication'] : 0;
    $creativity = isset($a['skill_creativity'])    ? (int)$a['skill_creativity']    : 0;
    $leadership = isset($a['skill_leadership'])    ? (int)$a['skill_leadership']    : 0;
    $empathy    = isset($a['skill_empathy'])       ? (int)$a['skill_empathy']       : 0;
    $tech       = isset($a['skill_tech'])          ? (int)$a['skill_tech']          : 0;
    $business   = isset($a['skill_business'])      ? (int)$a['skill_business']      : 0;
    $detail     = isset($a['skill_detail'])        ? (int)$a['skill_detail']        : 0;
    $outdoor    = isset($a['skill_outdoor'])       ? (int)$a['skill_outdoor']       : 0;

    $hasFav = function($subj) use ($fav) { return in_array($subj, $fav, true); };
    $hasInt = function($lbl)  use ($ints){ return in_array($lbl,  $ints, true); };

    $score = 0;

    switch ($slug) {
        /* Engineering / Architecture cluster */
        case 'civil_eng':
        case 'mechanical_eng':
        case 'electrical_eng':
        case 'architecture':
        case 'computer_engineering':
            if ($hasInt('Engineering & Construction')) $score += 35;
            if ($hasInt('Architecture & Urban Planning')) $score += 15;
            if ($hasInt('Science Research')) $score += 5;
            if ($hasFav('Math')) $score += 10;
            if ($hasFav('Science')) $score += 10;
            $score += $math * 5;
            $score += $science * 3;
            $score += $outdoor * 2;
            $score += $tech * 2;
            break;

        case 'computer_science':
        case 'information_technology':
        case 'information_systems':
        case 'web_animation_diploma':
            if ($hasInt('Computer & Technology')) $score += 40;
            if ($hasInt('Math & Data')) $score += 10;
            if ($hasInt('Science Research')) $score += 5;
            if ($hasFav('Math')) $score += 10;
            if ($hasFav('Technology')) $score += 10;
            $score += $math * 4;
            $score += $tech * 5;
            break;

        case 'multimedia_arts':
            if ($hasInt('Media & Communication')) $score += 20;
            if ($hasInt('Arts & Design')) $score += 20;
            if ($hasInt('Computer & Technology')) $score += 10;
            $score += $creativity * 5;
            $score += $tech * 3;
            break;

        /* Accountancy / Business cluster */
        case 'accountancy':
        case 'management_accounting':
        case 'financial_management':
            if ($hasInt('Accounting & Finance')) $score += 40;
            if ($hasInt('Business & Management')) $score += 10;
            if ($hasInt('Math & Data')) $score += 10;
            if ($hasFav('Math')) $score += 10;
            $score += $math * 5;
            $score += $detail * 4;
            $score += $business * 2;
            break;

        case 'business_admin':
        case 'entrepreneurship':
            if ($hasInt('Business & Management')) $score += 35;
            if ($hasInt('Entrepreneurship & Startups')) $score += 20;
            if ($hasInt('Accounting & Finance')) $score += 5;
            $score += $business * 5;
            $score += $leadership * 3;
            $score += $comm * 2;
            break;

        case 'marketing_management':
            if ($hasInt('Business & Management')) $score += 20;
            if ($hasInt('Media & Communication')) $score += 20;
            if ($hasInt('Arts & Design')) $score += 10;
            $score += $creativity * 4;
            $score += $comm * 4;
            break;

        /* Health / Biology cluster */
        case 'nursing':
        case 'biology':
            if ($hasInt('Nursing & Patient Care')) $score += 30;
            if ($hasInt('Health & Medicine')) $score += 20;
            if ($hasInt('Psychology & Counseling')) $score += 5;
            if ($hasFav('Science')) $score += 10;
            $score += $empathy * 6;
            $score += $science * 4;
            break;

        /* Tourism */
        case 'tourism':
            if ($hasInt('Tourism & Hospitality')) $score += 40;
            if ($hasInt('Business & Management')) $score += 10;
            if ($hasInt('Arts & Design')) $score += 5;
            $score += $comm * 5;
            $score += $leadership * 4;
            break;

        /* Communication / Media / Arts */
        case 'communication':
        case 'multimedia_arts': // also considered above but okay; adds creativity
            if ($hasInt('Media & Communication')) $score += 40;
            if ($hasInt('Arts & Design')) $score += 10;
            if ($hasInt('Psychology & Counseling')) $score += 5;
            if ($hasFav('English / Literature')) $score += 15;
            $score += $comm * 5;
            $score += $creativity * 4;
            break;

        /* Psychology / Social Work / Helping professions */
        case 'psychology':
        case 'social_work':
            if ($hasInt('Psychology & Counseling')) $score += 40;
            if ($hasInt('Social Work & Community')) $score += 10;
            if ($hasInt('Health & Medicine')) $score += 5;
            if ($hasFav('Science')) $score += 10;
            if ($hasFav('History / Social Studies')) $score += 10;
            $score += $empathy * 5;
            $score += $comm * 3;
            break;

        /* Teaching and education */
        case 'education_social_studies':
        case 'education_english':
        case 'education_elementary':
        case 'education_secondary':
            if ($hasInt('Education & Teaching')) $score += 40;
            if ($hasInt('Social Work & Community')) $score += 10;
            if ($hasFav('English / Literature')) $score += 10;
            if ($hasFav('History / Social Studies')) $score += 10;
            $score += $comm * 4;
            $score += $leadership * 3;
            $score += $empathy * 3;
            break;

        /* Humanities / Social Sciences / Law-prep */
        case 'political_science':
        case 'english_studies':
        case 'philosophy':
        case 'liberal_arts':
            if ($hasInt('Law & Criminology')) $score += 10;
            if ($hasInt('Psychology & Counseling')) $score += 10;
            if ($hasInt('Media & Communication')) $score += 10;
            if ($hasFav('English / Literature')) $score += 15;
            if ($hasFav('History / Social Studies')) $score += 15;
            $score += $comm * 4;
            $score += $creativity * 2;
            break;

        /* Criminology */
        case 'criminology':
            if ($hasInt('Law & Criminology')) $score += 40;
            if ($hasInt('Social Work & Community')) $score += 10;
            $score += $outdoor * 4;
            $score += $leadership * 3;
            break;

        /* Social work already covered above */
    }

    if ($learn === 'Mixed (Hands-on + Theory)') {
        $score += 5;
    }

    if ($score > 99) $score = 99;
    if ($score < 0)  $score = 0;
    return (int)round($score);
}

/* -------- Compute scores + filter by strand -------- */
$coursesWithScore = [];

if ($hasAssessment) {
    foreach ($courses as $c) {
        $c['match'] = compute_score_for_course($c['slug'], $answers);
        $coursesWithScore[] = $c;
    }

    // Filter by student's strandCode if we have one
    if ($strandCode) {
        $filtered = [];
        foreach ($coursesWithScore as $c) {
            if (empty($c['strandCodes']) || in_array($strandCode, $c['strandCodes'], true)) {
                $filtered[] = $c;
            }
        }
        if (!empty($filtered)) {
            $coursesWithScore = $filtered;
        }
    }

    // Sort by match descending
    usort($coursesWithScore, function($a, $b) {
        return $b['match'] <=> $a['match'];
    });
} else {
    $coursesWithScore = $courses;

    if ($strandCode) {
        $filtered = [];
        foreach ($coursesWithScore as $c) {
            if (empty($c['strandCodes']) || in_array($strandCode, $c['strandCodes'], true)) {
                $filtered[] = $c;
            }
        }
        if (!empty($filtered)) {
            $coursesWithScore = $filtered;
        }
    }
}

/* Find highest score for "Strongly Recommended" badge */
$highestMatch = 0;
foreach ($coursesWithScore as $c) {
    $m = $c['match'] ?? 0;
    if ($m > $highestMatch) $highestMatch = $m;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Recommended Courses</title>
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
                    <div class="mt-6 p-3 rounded-xl bg-white text-center border text-xs">
                        <p class="text-gray-500 mb-1">Match Score</p>
                        <p id="modal-match" class="text-2xl font-extrabold text-maroon">0%</p>
                    </div>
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
            <i data-lucide="sparkles" class="w-7 h-7 text-maroon mr-3"></i>
            Recommended Courses
        </h1>
        <p class="text-sm text-gray-500 mb-8">
            <?php if ($strandCode): ?>
                Based on your strand (<?= htmlspecialchars($strandCode) ?>) and your latest assessment.
            <?php else: ?>
                Personalized matches based on your latest assessment.
            <?php endif; ?>
        </p>

        <?php if (!$hasAssessment): ?>
            <div class="bg-white border border-dashed border-gray-300 rounded-2xl p-10 text-center">
                <p class="text-gray-600 mb-4">
                    You don’t have recommendations yet. Complete the assessment to see your best-fit courses.
                </p>
                <a href="assessment.php" class="inline-flex items-center px-5 py-3 bg-maroon text-white text-sm font-semibold rounded-full hover:bg-maroon-dark">
                    <i data-lucide="file-text" class="w-4 h-4 mr-2"></i> Go to Assessment
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                <?php foreach ($coursesWithScore as $course): 
                    $match = $course['match'] ?? 0;
                    $saved = in_array($course['db_id'], $savedCourseIds, true);
                    $isTop = ($match === $highestMatch && $match > 0);
                ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 flex flex-col">
                        <div class="flex items-start justify-between mb-5">
                            <div class="space-y-1">
                                <span class="inline-flex items-center px-3 py-1 rounded-full bg-green-50 text-green-700 text-xs font-semibold">
                                    <?= $match ?>% Match
                                </span>
                                <?php if ($isTop): ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-maroon text-white text-[11px] font-semibold">
                                        <i data-lucide="thumbs-up" class="w-3 h-3 mr-1"></i>
                                        Strongly Recommended
                                    </span>
                                <?php endif; ?>
                            </div>
                            <button
                                type="button"
                                class="bookmark-btn w-9 h-9 rounded-full border flex items-center justify-center text-xs
                                    <?= $saved ? 'bg-maroon text-white border-maroon' : 'bg-white text-gray-400 border-gray-300' ?>"
                                data-course-id="<?= $course['db_id'] ?>">
                                <i data-lucide="bookmark" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <p class="text-xs font-semibold text-gray-500 mb-1"><?= htmlspecialchars($course['strandTag']) ?></p>
                        <h2 class="text-xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($course['name']) ?></h2>
                        <p class="text-sm text-gray-600 mb-4">
                            <?= htmlspecialchars($course['shortDescription']) ?>
                        </p>

                        <div class="mb-4">
                            <p class="text-xs font-semibold text-gray-500 mb-1">Key Skills</p>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($course['requiredSkills'] as $skill): ?>
                                    <span class="inline-flex px-3 py-1 rounded-full bg-green-50 text-green-700 text-xs">
                                        <?= htmlspecialchars($skill) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-auto w-full inline-flex items-center justify-center px-4 py-3 border border-maroon text-maroon font-semibold text-sm rounded-full hover:bg-maroon hover:text-white transition-colors"
                            data-course-slug="<?= htmlspecialchars($course['slug']) ?>">
                            View Details <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        const CURRENT_USER_NAME = "<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>";
        const SMARTCHOICE_COURSES = <?= json_encode($coursesWithScore, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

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
                                <a href="recomendation.php" class="text-sm font-medium hover:text-white/80 border-b-2 border-white">Recommendations</a>
                                <a href="saved.php" class="text-sm font-medium hover:text-white/80">Saved</a>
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
            document.getElementById('modal-match').innerText = (course.match ?? 0) + '%';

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

        // Make entire tab clickable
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

        /* ------------ Save / Unsave (bookmark) ------------ */
        async function toggleSaved(courseId, button) {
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
                    alert('Server returned invalid response. Raw output:\n\n' + text.substring(0, 200));
                    return;
                }

                if (!data.success) {
                    alert(data.message || 'Could not update saved course.');
                    return;
                }

                const saved = data.saved;
                if (saved) {
                    button.classList.remove('bg-white', 'text-gray-400', 'border-gray-300');
                    button.classList.add('bg-maroon', 'text-white', 'border-maroon');
                } else {
                    button.classList.add('bg-white', 'text-gray-400', 'border-gray-300');
                    button.classList.remove('bg-maroon', 'text-white', 'border-maroon');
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

            document.querySelectorAll('.bookmark-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const id = parseInt(btn.getAttribute('data-course-id'), 10);
                    toggleSaved(id, btn);
                });
            });
        });
    </script>
</body>
</html>
