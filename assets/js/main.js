/**
 * MedConnect - Core JS Engine
 * Handles Canvas Particle System, Theme Engines, Loading Wrapper, Ripple Click, Counters
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Loading Wrapper Fade-out
    const loader = document.getElementById('loader-wrapper');
    if (loader) {
        setTimeout(() => {
            loader.style.opacity = '0';
            loader.style.visibility = 'hidden';
        }, 400);
    }

    // 2. Theme Switching Logic
    const themeBtn = document.getElementById('theme-toggle-btn');
    const themeMenu = document.getElementById('theme-dropdown-menu');
    const htmlElem = document.documentElement;

    // Load initial theme from localStorage
    const savedTheme = localStorage.getItem('medconnect-theme') || 'midnight';
    htmlElem.setAttribute('data-theme', savedTheme);

    if (themeBtn && themeMenu) {
        themeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            themeMenu.style.display = themeMenu.style.display === 'flex' ? 'none' : 'flex';
        });

        document.addEventListener('click', () => {
            themeMenu.style.display = 'none';
        });

        // Set theme handlers
        const themeChoices = themeMenu.querySelectorAll('button');
        themeChoices.forEach(choice => {
            choice.addEventListener('click', () => {
                const themeVal = choice.getAttribute('data-set-theme');
                htmlElem.setAttribute('data-theme', themeVal);
                localStorage.setItem('medconnect-theme', themeVal);
                showToast(`Switched to ${choice.textContent.trim()} Theme`, 'success');
            });
        });
    }

    // 3. Canvas Particle Background
    initParticleCanvas();

    // 4. Interactive Counter Animations
    animateCounters();

    // 5. Ripple Click Effect
    initRippleEffect();

    // 6. Toast trigger for session messages
    triggerSessionToasts();

    // 7. Scroll reveal animations
    initScrollReveal();

    // 8. FAQ Accordion
    initFaqAccordion();
});

// Canvas Particle Engine
function initParticleCanvas() {
    const canvas = document.getElementById('particle-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    let particles = [];
    const isDashboard = Boolean(document.querySelector('.dashboard-layout'));
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isSmallScreen = window.matchMedia('(max-width: 768px)').matches;
    const particleCount = prefersReducedMotion ? 0 : (isDashboard ? 22 : (isSmallScreen ? 28 : 45));
    const linkDistance = isDashboard ? 90 : 110;
    const frameInterval = isDashboard ? 1000 / 30 : 1000 / 45;
    let lastFrameTime = 0;

    // Set canvas dimensions
    function resizeCanvas() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    if (particleCount === 0) {
        canvas.style.display = 'none';
        return;
    }

    class Particle {
        constructor() {
            this.x = Math.random() * canvas.width;
            this.y = Math.random() * canvas.height;
            this.size = Math.random() * 3 + 1;
            this.speedX = Math.random() * 0.8 - 0.4;
            this.speedY = Math.random() * 0.8 - 0.4;
            // Theme accent colors or neutral white
            this.color = 'rgba(255, 255, 255, 0.15)';
        }

        update() {
            this.x += this.speedX;
            this.y += this.speedY;

            if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
            if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;
        }

        draw() {
            ctx.fillStyle = this.color;
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    // Initialize particles
    for (let i = 0; i < particleCount; i++) {
        particles.push(new Particle());
    }

    function animate() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        // Render links between particles
        for (let i = 0; i < particles.length; i++) {
            particles[i].update();
            particles[i].draw();

            for (let j = i + 1; j < particles.length; j++) {
                const dx = particles[i].x - particles[j].x;
                const dy = particles[i].y - particles[j].y;
                const distance = Math.sqrt(dx * dx + dy * dy);

                if (distance < linkDistance) {
                    ctx.strokeStyle = `rgba(255, 255, 255, ${0.06 - (distance / linkDistance) * 0.06})`;
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(particles[i].x, particles[i].y);
                    ctx.lineTo(particles[j].x, particles[j].y);
                    ctx.stroke();
                }
            }
        }
    }

    function animateFrame(timestamp) {
        if (document.hidden) {
            requestAnimationFrame(animateFrame);
            return;
        }

        if (timestamp - lastFrameTime >= frameInterval) {
            lastFrameTime = timestamp;
            animate();
        }

        requestAnimationFrame(animateFrame);
    }

    requestAnimationFrame(animateFrame);
}

// Toast Alert System
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) {
        const div = document.createElement('div');
        div.id = 'toast-container';
        document.body.appendChild(div);
    }

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    // Choose icons based on status type
    let iconClass = 'fa-info-circle';
    if (type === 'success') iconClass = 'fa-check-circle';
    if (type === 'warning') iconClass = 'fa-exclamation-triangle';
    if (type === 'error') iconClass = 'fa-times-circle';

    toast.innerHTML = `
        <span style="font-size: 1.25rem;">
            <i class="fas ${iconClass}"></i>
        </span>
        <div>${message}</div>
    `;

    document.getElementById('toast-container').appendChild(toast);

    // Fade out after 4.5 seconds
    setTimeout(() => {
        toast.style.transform = 'translateX(120%)';
        toast.style.transition = 'transform 0.4s ease-in-out';
        setTimeout(() => toast.remove(), 400);
    }, 4500);
}

// Session PHP Toast trigger helper
function triggerSessionToasts() {
    const toastData = document.getElementById('session-toast-trigger');
    if (toastData) {
        const msg = toastData.getAttribute('data-msg');
        const type = toastData.getAttribute('data-type');
        if (msg) showToast(msg, type);
    }
}

// Micro-animations: Counter incremental animation
function animateCounters() {
    const counters = document.querySelectorAll('.animate-counter');
    counters.forEach(counter => {
        const target = +counter.getAttribute('data-target');
        const duration = 2000; // ms
        const stepTime = Math.abs(Math.floor(duration / target));
        let current = 0;
        
        const timer = setInterval(() => {
            current += Math.ceil(target / 100);
            if (current >= target) {
                counter.textContent = target;
                clearInterval(timer);
            } else {
                counter.textContent = current;
            }
        }, 20);
    });
}

// Apple-level Smooth Ripple Click Effect
function initRippleEffect() {
    document.addEventListener('click', function (e) {
        const target = e.target.closest('.btn, .symptom-tag, .theme-menu button');
        if (!target) return;

        const circle = document.createElement('span');
        const diameter = Math.max(target.clientWidth, target.clientHeight);
        const radius = diameter / 2;

        const rect = target.getBoundingClientRect();
        circle.style.width = circle.style.height = `${diameter}px`;
        circle.style.left = `${e.clientX - rect.left - radius}px`;
        circle.style.top = `${e.clientY - rect.top - radius}px`;
        circle.classList.add('ripple-effect');

        // Check if ripple css is loaded or inject manually
        const existingRipple = target.querySelector('.ripple-effect');
        if (existingRipple) {
            existingRipple.remove();
        }

        target.appendChild(circle);
        circle.style.position = 'absolute';
        circle.style.borderRadius = '50%';
        circle.style.transform = 'scale(0)';
        circle.style.animation = 'ripple 0.6s linear';
        circle.style.backgroundColor = 'rgba(255, 255, 255, 0.25)';
        circle.style.pointerEvents = 'none';

        // Add custom keyframe to stylesheet if not defined
        if (!document.getElementById('ripple-css')) {
            const style = document.createElement('style');
            style.id = 'ripple-css';
            style.innerHTML = `
                @keyframes ripple {
                    to {
                        transform: scale(4);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        }
    });
}

// Scroll Reveal Action
function initScrollReveal() {
    const reveals = document.querySelectorAll('.scroll-reveal');
    
    function reveal() {
        reveals.forEach(element => {
            const windowHeight = window.innerHeight;
            const elementTop = element.getBoundingClientRect().top;
            const elementVisible = 100; // threshold

            if (elementTop < windowHeight - elementVisible) {
                element.classList.add('active');
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
                element.style.transition = 'all 0.8s cubic-bezier(0.16, 1, 0.3, 1)';
            }
        });
    }

    // Set initial style
    reveals.forEach(e => {
        e.style.opacity = '0';
        e.style.transform = 'translateY(20px)';
    });

    window.addEventListener('scroll', reveal);
    reveal(); // run once initially
}

// FAQ Accordion
function initFaqAccordion() {
    const questions = document.querySelectorAll('.faq-question');
    questions.forEach(q => {
        q.addEventListener('click', () => {
            const item = q.parentElement;
            item.classList.toggle('active');
            
            // Close other ones
            document.querySelectorAll('.faq-item').forEach(other => {
                if (other !== item) other.classList.remove('active');
            });
        });
    });
}
