<?php
/**
 * MedConnect - Spectacular Landing Homepage
 */
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

// Fetch default specializations to show in Specialists section
$db = getDBConnection();
$stmt = $db->query("SELECT * FROM specializations LIMIT 6");
$specs = $stmt->fetchAll();
?>

<!-- Hero Section -->
<section class="container hero-section">
    <div class="hero-content">
        <div style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; background: rgba(6, 182, 212, 0.1); border: 1px solid rgba(6, 182, 212, 0.2); border-radius: 50px; margin-bottom: 25px; color: var(--accent); font-size: 0.85rem; font-weight: 600;">
            <i class="fa-solid fa-sparkles"></i> AI-Powered Healthcare Matching
        </div>
        <h1>
            Connecting Patients to the <br>
            <span>Right Doctors Instantly</span>
        </h1>
        <p>
            Experience the future of healthcare. Describe your symptoms, get matched with verified specialists in real-time, consult securely via video, and manage prescriptions—all in one place.
        </p>
        
        <div class="hero-ctas">
            <a href="patient/book.php" class="btn btn-primary">
                <i class="fa-solid fa-calendar-check"></i> Find Doctor
            </a>
            <a href="register.php" class="btn btn-secondary" onclick="setTimeout(() => toggleRegTab('doctor'), 100)">
                <i class="fa-solid fa-user-md"></i> Become Doctor
            </a>
        </div>
    </div>
    
    <div class="hero-visual">
        <!-- SVG Graphic: Modern futuristic stethoscope with glow effects -->
        <svg viewBox="0 0 500 500" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="grad1" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#06b6d4" />
                    <stop offset="100%" stop-color="#3b82f6" />
                </linearGradient>
                <filter id="glow" x="-20%" y="-20%" width="140%" height="140%">
                    <feGaussianBlur stdDeviation="15" result="blur" />
                    <feComposite in="SourceGraphic" in2="blur" operator="over" />
                </filter>
            </defs>
            <circle cx="250" cy="250" r="180" fill="url(#grad1)" fill-opacity="0.05" stroke="url(#grad1)" stroke-width="1.5" stroke-dasharray="10 5" />
            <circle cx="250" cy="250" r="140" fill="url(#grad1)" fill-opacity="0.05" />
            <!-- Floating nodes representing telemedicine connection -->
            <path d="M180 180 Q250 140 320 180 T400 300" stroke="url(#grad1)" stroke-width="3" stroke-linecap="round" filter="url(#glow)"/>
            <circle cx="180" cy="180" r="10" fill="#06b6d4" filter="url(#glow)" />
            <circle cx="320" cy="180" r="10" fill="#3b82f6" filter="url(#glow)" />
            <circle cx="250" cy="250" r="40" fill="#0b132b" stroke="url(#grad1)" stroke-width="3" />
            <path d="M242 250 H258 M250 242 V258" stroke="#06b6d4" stroke-width="4" stroke-linecap="round" />
        </svg>

        <!-- Floating Cards Widget 1 -->
        <div class="floating-widget w1">
            <div style="background: rgba(16, 185, 129, 0.2); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--success);">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <h5 style="font-size: 0.85rem; margin-bottom: 2px;">Fully Secure</h5>
                <p style="color: var(--text-secondary); font-size: 0.75rem;">100% HIPAA compliant data</p>
            </div>
        </div>

        <!-- Floating Cards Widget 2 -->
        <div class="floating-widget w2">
            <div style="background: rgba(6, 182, 212, 0.2); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--accent);">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div>
                <h5 style="font-size: 0.85rem; margin-bottom: 2px;">Smart Matching</h5>
                <p style="color: var(--text-secondary); font-size: 0.75rem;">Instant symptom parsing</p>
            </div>
        </div>
    </div>
</section>

<!-- Stats Counters Section -->
<section class="stats-section">
    <div class="container stats-grid">
        <div class="stat-card">
            <h3><span class="animate-counter" data-target="98">0</span>%</h3>
            <p>Symptom Match Accuracy</p>
        </div>
        <div class="stat-card">
            <h3><span class="animate-counter" data-target="15">0</span>K+</h3>
            <p>Active Consultations</p>
        </div>
        <div class="stat-card">
            <h3><span class="animate-counter" data-target="120">0</span>+</h3>
            <p>Certified Medical Specialist</p>
        </div>
        <div class="stat-card">
            <h3><span class="animate-counter" data-target="4">0</span>.9</h3>
            <p>Patient Satisfaction Star</p>
        </div>
    </div>
</section>

<!-- Core Features Section -->
<section id="features" class="container features-section scroll-reveal">
    <div class="section-title">
        <h2>Intelligent Platform Features</h2>
        <p>MedConnect combines advanced matching algorithms, security standards, and high-fidelity video tools to reshape patient outcomes.</p>
    </div>
    
    <div class="features-grid">
        <div class="glass-panel">
            <div style="font-size: 2rem; color: var(--accent); margin-bottom: 20px;">
                <i class="fa-solid fa-brain"></i>
            </div>
            <h3 style="margin-bottom: 12px; font-size: 1.25rem;">Smart Doctor Matching</h3>
            <p style="color: var(--text-secondary); font-size: 0.95rem; line-height: 1.6;">
                Describe your symptoms in natural language. Our system automatically parses constraints to discover the correct specialization and match available hours.
            </p>
        </div>

        <div class="glass-panel">
            <div style="font-size: 2rem; color: var(--accent); margin-bottom: 20px;">
                <i class="fa-solid fa-video"></i>
            </div>
            <h3 style="margin-bottom: 12px; font-size: 1.25rem;">Telemedicine Suite</h3>
            <p style="color: var(--text-secondary); font-size: 0.95rem; line-height: 1.6;">
                Connect instantly with doctors via HD video, voice calls, or dynamic chat. Safely upload medical lab reports and images directly inside the messaging console.
            </p>
        </div>

        <div class="glass-panel">
            <div style="font-size: 2rem; color: var(--accent); margin-bottom: 20px;">
                <i class="fa-solid fa-file-prescription"></i>
            </div>
            <h3 style="margin-bottom: 12px; font-size: 1.25rem;">E-Prescriptions System</h3>
            <p style="color: var(--text-secondary); font-size: 0.95rem; line-height: 1.6;">
                Receive digital drug prescriptions directly from consultations. Download layout-perfect documents, print easily, or share with local pharmacies.
            </p>
        </div>
    </div>
</section>

<!-- Specialists Section -->
<section id="specialists" class="container scroll-reveal" style="padding: 80px 0;">
    <div class="section-title">
        <h2>Consult Across Specializations</h2>
        <p>Book digital appointments with verified hospital practitioners across multiple clinical focus disciplines.</p>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px;">
        <?php foreach ($specs as $spec): 
            // Map default icons to fontawesome classes
            $icon = 'fa-stethoscope';
            if ($spec['icon'] === 'tooth') $icon = 'fa-tooth';
            if ($spec['icon'] === 'venus') $icon = 'fa-venus';
            if ($spec['icon'] === 'sparkles') $icon = 'fa-wand-magic-sparkles';
            if ($spec['icon'] === 'heart') $icon = 'fa-heart-pulse';
            if ($spec['icon'] === 'brain') $icon = 'fa-brain';
            if ($spec['icon'] === 'mental') $icon = 'fa-head-side-virus';
            if ($spec['icon'] === 'bone') $icon = 'fa-bone';
            if ($spec['icon'] === 'child') $icon = 'fa-child';
            if ($spec['icon'] === 'eye') $icon = 'fa-eye';
        ?>
            <div class="glass-panel" style="text-align: center; padding: 35px 25px;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: rgba(6, 182, 212, 0.1); border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto; color: var(--accent); font-size: 1.5rem;">
                    <i class="fa-solid <?php echo $icon; ?>"></i>
                </div>
                <h4 style="margin-bottom: 10px; font-size: 1.15rem;"><?php echo htmlspecialchars($spec['name']); ?></h4>
                <p style="color: var(--text-secondary); font-size: 0.85rem; line-height: 1.5;"><?php echo htmlspecialchars($spec['description']); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- How It Works Section -->
<section id="how-it-works" class="container scroll-reveal" style="padding: 80px 0; border-top: 1px solid var(--border-color);">
    <div class="section-title">
        <h2>Seamless Scheduling in 4 Steps</h2>
        <p>Get matched, connected, and treated without wasting time in hospital queue lines.</p>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 30px; position: relative;">
        <div class="glass-panel" style="text-align: center; position: relative;">
            <div style="position: absolute; top: -15px; left: 20px; background: var(--accent-grad); color: #fff; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800;">1</div>
            <h4 style="margin: 15px 0 10px 0;">Select Symptoms</h4>
            <p style="color: var(--text-secondary); font-size: 0.85rem;">Click matching indicators or specify illness traits.</p>
        </div>
        <div class="glass-panel" style="text-align: center; position: relative;">
            <div style="position: absolute; top: -15px; left: 20px; background: var(--accent-grad); color: #fff; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800;">2</div>
            <h4 style="margin: 15px 0 10px 0;">Match Specialists</h4>
            <p style="color: var(--text-secondary); font-size: 0.85rem;">Our systems identify qualifications and ratings instantly.</p>
        </div>
        <div class="glass-panel" style="text-align: center; position: relative;">
            <div style="position: absolute; top: -15px; left: 20px; background: var(--accent-grad); color: #fff; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800;">3</div>
            <h4 style="margin: 15px 0 10px 0;">Reserve Free Slot</h4>
            <p style="color: var(--text-secondary); font-size: 0.85rem;">Select your preferred time block on the active calendar.</p>
        </div>
        <div class="glass-panel" style="text-align: center; position: relative;">
            <div style="position: absolute; top: -15px; left: 20px; background: var(--accent-grad); color: #fff; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800;">4</div>
            <h4 style="margin: 15px 0 10px 0;">Start Tele-Consult</h4>
            <p style="color: var(--text-secondary); font-size: 0.85rem;">Open the telemetry panel to start video and chat messaging.</p>
        </div>
    </div>
</section>

<!-- Testimonials Carousel Section -->
<section class="container scroll-reveal" style="padding: 80px 0;">
    <div class="section-title">
        <h2>What Our Patients Say</h2>
        <p>Discover real patient evaluations and hospital success records.</p>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
        <div class="glass-panel" style="padding: 40px; display: flex; flex-direction: column; justify-content: space-between;">
            <p style="font-style: italic; color: var(--text-secondary); line-height: 1.6; font-size: 1.05rem;">
                "I was suffering from a sudden tooth ache on a Sunday. Using MedConnect, I described my symptom, got matched with Dr. Smith, and reserved a slot for Monday morning. The treatment was prompt and highly professional. Highly recommended!"
            </p>
            <div style="display: flex; align-items: center; gap: 15px; margin-top: 30px;">
                <div style="width: 50px; height: 50px; border-radius: 50%; background: #475569; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700;">JD</div>
                <div>
                    <h5 style="font-size: 1rem;">John Doe</h5>
                    <p style="color: var(--text-secondary); font-size: 0.8rem;">Patient since 2026</p>
                </div>
            </div>
        </div>

        <div class="glass-panel" style="padding: 40px; display: flex; flex-direction: column; justify-content: space-between;">
            <p style="font-style: italic; color: var(--text-secondary); line-height: 1.6; font-size: 1.05rem;">
                "The telemedicine chat console operates flawlessly. I uploaded my child's blood reports, Dr. Davis checked them during our call, and sent back the prescription instantly. Being able to print it at home saved us a trip to the clinic!"
            </p>
            <div style="display: flex; align-items: center; gap: 15px; margin-top: 30px;">
                <div style="width: 50px; height: 50px; border-radius: 50%; background: #475569; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700;">AM</div>
                <div>
                    <h5 style="font-size: 1rem;">Alice Miller</h5>
                    <p style="color: var(--text-secondary); font-size: 0.8rem;">Mother of two</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call-To-Action Glass Block -->
<section class="container scroll-reveal" style="margin-bottom: 80px;">
    <div class="glass-panel" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.15) 0%, rgba(59, 130, 246, 0.15) 100%); text-align: center; padding: 60px 40px; border-color: rgba(6, 182, 212, 0.3);">
        <h2 style="font-size: 2.2rem; margin-bottom: 15px;">Ready to consult with a specialist?</h2>
        <p style="color: var(--text-secondary); max-width: 550px; margin: 0 auto 30px auto; font-size: 1.05rem;">
            Sign up today to access smart scheduling, electronic clinical records, and direct digital telemedicine channels.
        </p>
        <a href="register.php" class="btn btn-primary" style="padding: 14px 40px; font-size: 1rem;">
            <i class="fa-solid fa-circle-arrow-right"></i> Get Started Now
        </a>
    </div>
</section>

<!-- FAQ Accordion Section -->
<section id="faq" class="container scroll-reveal" style="padding: 80px 0; border-top: 1px solid var(--border-color);">
    <div class="section-title">
        <h2>Frequently Asked Questions</h2>
        <p>Have questions about appointment booking, pricing, or file sharing? Find quick answers below.</p>
    </div>
    
    <div class="faq-container">
        <div class="faq-item">
            <div class="faq-question">
                What symptoms are mapped to specializations?
                <i class="fa-solid fa-chevron-down"></i>
            </div>
            <div class="faq-answer">
                <p>We map standard symptoms like "Tooth ache" directly to Dentist, "Pregnancy checkup" to Gynecologist, "Chest pain" to Cardiologist, "Fever" to General Practitioner, and more. Our symptom matching tool selects the exact specialization for you.</p>
            </div>
        </div>

        <div class="faq-item">
            <div class="faq-question">
                How does the admin approve doctor registration?
                <i class="fa-solid fa-chevron-down"></i>
            </div>
            <div class="faq-answer">
                <p>To maintain clinical safety, all registered doctors remain in "pending" status. The admin logs into the Admin Dashboard, inspects qualifications/licenses, and approves them, enabling them to configure working calendars and receive bookings.</p>
            </div>
        </div>

        <div class="faq-item">
            <div class="faq-question">
                How does the local telemedicine chat work?
                <i class="fa-solid fa-chevron-down"></i>
            </div>
            <div class="faq-answer">
                <p>The system uses secure AJAX requests to load messages instantly inside the active consultation screen. Users can share text, upload diagnostic reports, images, and launch simulated WebRTC call panels.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
