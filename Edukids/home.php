<?php
// home.php - EduKids Homepage
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-text">
            <h1>Welcome to <span class="highlight">EduKids</span>!</h1>
            <p>Learn, Play, and Grow with interactive lessons designed for primary school pupils.</p>
            <p class="sub-text">Explore fun courses in Mathematics, English, Science, and more!</p>
            <div class="hero-buttons">
                <a href="pages/register.php" class="btn btn-primary">🚀 Get Started Free</a>
                <a href="pages/courses.php" class="btn btn-secondary">📖 Browse Courses</a>
            </div>
        </div>
        <div class="hero-image">
            <div class="hero-emoji">🎓</div>
            <div class="floating-icons">
                <span class="float-icon">📚</span>
                <span class="float-icon">✏️</span>
                <span class="float-icon">🧮</span>
                <span class="float-icon">🔬</span>
                <span class="float-icon">🌍</span>
                <span class="float-icon">🎨</span>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features">
    <div class="features-header">
        <h2>Why Choose <span class="highlight">EduKids</span>?</h2>
        <p>We make learning fun, engaging, and accessible for every child.</p>
    </div>
    <div class="features-grid">
        <div class="feature-box">
            <div class="feature-icon">📖</div>
            <h3>Interactive Lessons</h3>
            <p>Engaging videos, quizzes, and activities for every subject.</p>
        </div>
        <div class="feature-box">
            <div class="feature-icon">🏆</div>
            <h3>Fun Learning</h3>
            <p>Earn badges and points as you progress through courses.</p>
        </div>
        <div class="feature-box">
            <div class="feature-icon">👨‍👩‍👦</div>
            <h3>Parent Dashboard</h3>
            <p>Track your child's learning progress in real-time.</p>
        </div>
        <div class="feature-box">
            <div class="feature-icon">👨‍🏫</div>
            <h3>Teacher Tools</h3>
            <p>Create courses, manage students, and track performance.</p>
        </div>
        <div class="feature-box">
            <div class="feature-icon">💳</div>
            <h3>Easy Payments</h3>
            <p>Secure and convenient payment options for parents.</p>
        </div>
        <div class="feature-box">
            <div class="feature-icon">📈</div>
            <h3>Progress Tracking</h3>
            <p>Monitor academic progress with detailed reports.</p>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats">
    <div class="stats-grid">
        <div class="stat-item">
            <h3>6+</h3>
            <p>📚 Courses Available</p>
        </div>
        <div class="stat-item">
            <h3>100+</h3>
            <p>📖 Interactive Lessons</p>
        </div>
        <div class="stat-item">
            <h3>500+</h3>
            <p>👨‍🎓 Happy Students</p>
        </div>
        <div class="stat-item">
            <h3>50+</h3>
            <p>👨‍🏫 Qualified Teachers</p>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="cta-content">
        <h2>Ready to Start Learning?</h2>
        <p>Join thousands of students who are already learning with EduKids.</p>
        <a href="pages/register.php" class="btn btn-primary btn-large">🚀 Get Started Now</a>
    </div>
</section>

<style>
/* ============================================
   HOMEPAGE STYLES
   ============================================ */

/* Hero Section */
.hero {
    background: linear-gradient(135deg, #e8f5e9 0%, #e3f2fd 100%);
    padding: 60px 20px;
    border-radius: 0 0 30px 30px;
    margin-bottom: 40px;
    position: relative;
    overflow: hidden;
}

.hero-content {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 40px;
}

.hero-text {
    flex: 1;
    min-width: 300px;
}

.hero-text h1 {
    font-size: 48px;
    color: #1a237e;
    margin-bottom: 15px;
    line-height: 1.2;
}

.hero-text h1 .highlight {
    background: linear-gradient(135deg, #4CAF50, #2196F3);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.hero-text p {
    font-size: 20px;
    color: #555;
    margin-bottom: 10px;
    line-height: 1.6;
}

.hero-text .sub-text {
    font-size: 16px;
    color: #777;
    margin-bottom: 25px;
}

.hero-buttons {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.hero-image {
    flex: 0 0 300px;
    text-align: center;
    position: relative;
}

.hero-emoji {
    font-size: 120px;
    animation: float 3s ease-in-out infinite;
}

.floating-icons {
    position: absolute;
    width: 100%;
    height: 100%;
    top: 0;
    left: 0;
    pointer-events: none;
}

.float-icon {
    position: absolute;
    font-size: 30px;
    animation: floatIcon 4s ease-in-out infinite;
}

.float-icon:nth-child(1) { top: 10%; left: 5%; animation-delay: 0s; }
.float-icon:nth-child(2) { top: 20%; right: 5%; animation-delay: 0.5s; }
.float-icon:nth-child(3) { bottom: 30%; left: 0%; animation-delay: 1s; }
.float-icon:nth-child(4) { bottom: 20%; right: 0%; animation-delay: 1.5s; }
.float-icon:nth-child(5) { top: 50%; left: -10%; animation-delay: 2s; }
.float-icon:nth-child(6) { bottom: 10%; right: -10%; animation-delay: 2.5s; }

@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-20px); }
}

@keyframes floatIcon {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-15px) rotate(10deg); }
}

/* Buttons */
.btn {
    display: inline-block;
    padding: 14px 35px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 700;
    font-size: 16px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.btn-primary {
    background: linear-gradient(135deg, #4CAF50, #388E3C);
    color: white;
    box-shadow: 0 4px 15px rgba(76, 175, 80, 0.4);
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(76, 175, 80, 0.5);
}

.btn-secondary {
    background: linear-gradient(135deg, #2196F3, #1976D2);
    color: white;
    box-shadow: 0 4px 15px rgba(33, 150, 243, 0.4);
}

.btn-secondary:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(33, 150, 243, 0.5);
}

.btn-large {
    padding: 18px 50px;
    font-size: 20px;
}

/* Features Section */
.features {
    max-width: 1200px;
    margin: 0 auto 60px;
    padding: 0 20px;
}

.features-header {
    text-align: center;
    margin-bottom: 50px;
}

.features-header h2 {
    font-size: 36px;
    color: #1a237e;
    margin-bottom: 10px;
}

.features-header h2 .highlight {
    background: linear-gradient(135deg, #4CAF50, #2196F3);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.features-header p {
    color: #666;
    font-size: 18px;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 30px;
}

.feature-box {
    background: white;
    padding: 35px 25px;
    border-radius: 20px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.06);
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.feature-box:hover {
    transform: translateY(-10px);
    border-color: #4CAF50;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
}

.feature-icon {
    font-size: 50px;
    margin-bottom: 15px;
    display: inline-block;
    background: #f0f8ff;
    padding: 15px;
    border-radius: 50%;
    width: 80px;
    height: 80px;
    line-height: 50px;
}

.feature-box h3 {
    color: #1a237e;
    margin-bottom: 10px;
    font-size: 20px;
}

.feature-box p {
    color: #666;
    font-size: 15px;
    line-height: 1.6;
}

/* Stats Section */
.stats {
    background: linear-gradient(135deg, #1a237e, #0d47a1);
    padding: 60px 20px;
    margin: 40px 0;
}

.stats-grid {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
}

.stat-item {
    text-align: center;
    color: white;
}

.stat-item h3 {
    font-size: 48px;
    font-weight: 700;
    margin-bottom: 5px;
    background: linear-gradient(135deg, #fff, #b3e5fc);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.stat-item p {
    font-size: 16px;
    opacity: 0.9;
}

/* CTA Section */
.cta-section {
    max-width: 1200px;
    margin: 0 auto 60px;
    padding: 0 20px;
}

.cta-content {
    background: linear-gradient(135deg, #e8f5e9, #e3f2fd);
    padding: 60px 40px;
    border-radius: 30px;
    text-align: center;
}

.cta-content h2 {
    font-size: 36px;
    color: #1a237e;
    margin-bottom: 15px;
}

.cta-content p {
    font-size: 18px;
    color: #555;
    margin-bottom: 25px;
}

/* Responsive */
@media (max-width: 768px) {
    .hero-text h1 {
        font-size: 32px;
    }
    
    .hero-text p {
        font-size: 16px;
    }
    
    .hero-image {
        flex: 0 0 100%;
    }
    
    .hero-emoji {
        font-size: 80px;
    }
    
    .float-icon {
        display: none;
    }
    
    .features-header h2 {
        font-size: 28px;
    }
    
    .stat-item h3 {
        font-size: 32px;
    }
    
    .cta-content {
        padding: 40px 20px;
    }
    
    .cta-content h2 {
        font-size: 28px;
    }
    
    .btn-large {
        padding: 14px 30px;
        font-size: 16px;
    }
}

@media (max-width: 480px) {
    .hero-text h1 {
        font-size: 26px;
    }
    
    .hero-buttons {
        flex-direction: column;
        width: 100%;
    }
    
    .hero-buttons .btn {
        text-align: center;
    }
    
    .features-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
include 'includes/footer.php';
?>