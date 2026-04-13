<?php
// Start PHP session for user authentication
session_start();

// Database connection
require_once 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodShare - Donation System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@700;800;900&display=swap" rel="stylesheet">
    <style>
        /* Global Styles */
        :root {
            --primary: #4CAF50;
            --primary-dark: #388E3C;
            --primary-light: #C8E6C9;
            --secondary: #FFC107;
            --white: #FFFFFF;
            --gray: #F5F5F5;
            --text: #333333;
            --dark: #1B5E20;
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { line-height: 1.6; color: var(--text); background-color: var(--gray); font-family: 'Poppins', sans-serif; overflow-x: hidden; }
        h1, h2, h3, h4 { font-family: 'Montserrat', sans-serif; font-weight: 700; }
        .container { width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 15px; }
        section { padding: 100px 0; }
        
        /* Buttons */
        .btn {
            display: inline-block; padding: 14px 28px; background-color: var(--primary); color: var(--white);
            border: none; border-radius: 50px; cursor: pointer; font-weight: 600; text-transform: uppercase;
            letter-spacing: 1px; transition: var(--transition); text-decoration: none; text-align: center;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3); position: relative; overflow: hidden;
        }
        .btn:hover { background-color: var(--primary-dark); transform: translateY(-3px); box-shadow: 0 8px 20px rgba(76, 175, 80, 0.4); }
        .btn-outline { background-color: transparent; border: 2px solid var(--white); color: var(--white); }
        .btn-outline:hover { background-color: var(--white); color: var(--primary); }
        .btn-accent { background-color: #FF5722; box-shadow: 0 4px 15px rgba(255, 87, 34, 0.3); }
        .btn-accent:hover { background-color: #E64A19; box-shadow: 0 8px 20px rgba(255, 87, 34, 0.4); }

        /* Typography */
        .section-title { text-align: center; margin-bottom: 60px; font-size: 2.8rem; color: var(--dark); }
        .section-subtitle { text-align: center; max-width: 700px; margin: 0 auto 50px; font-size: 1.2rem; color: #666; }

        /* Header & Nav */
        header { background-color: var(--white); box-shadow: var(--shadow); position: fixed; width: 100%; top: 0; z-index: 1000; transition: var(--transition); }
        header.scrolled { padding: 10px 0; background-color: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 20px 0; }
        .logo { font-size: 2rem; font-weight: 900; color: var(--primary); display: flex; align-items: center; text-decoration: none; }
        .logo i { margin-right: 10px; color: var(--secondary); }
        .nav-links { display: flex; list-style: none; }
        .nav-links li { margin-left: 30px; }
        .nav-links a { font-weight: 600; text-decoration: none; color: var(--text); transition: var(--transition); }
        .nav-links a:hover { color: var(--primary); }
        .mobile-menu-btn { display: none; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--primary); z-index: 1001; }

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=1470&q=80');
            background-size: cover; background-position: center; background-attachment: fixed;
            height: 100vh; display: flex; align-items: center; text-align: center; color: var(--white);
        }
        .hero-content { max-width: 900px; margin: 0 auto; animation: fadeIn 1.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .hero h1 { font-size: 4rem; margin-bottom: 25px; line-height: 1.2; }
        .hero p { font-size: 1.3rem; margin-bottom: 40px; }
        .hero-btns { display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; }

        /* About Section */
        .about-content { display: flex; align-items: center; gap: 60px; }
        .about-img { flex: 1; border-radius: 15px; overflow: hidden; box-shadow: var(--shadow); }
        .about-img img { width: 100%; display: block; transition: transform 0.5s ease; }
        .about-img:hover img { transform: scale(1.05); }
        .about-text { flex: 1; }
        .about-text h2 { font-size: 2.5rem; margin-bottom: 25px; color: var(--dark); }
        .features { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-top: 30px; }
        .feature-item { display: flex; align-items: flex-start; gap: 15px; }
        .feature-icon { background-color: var(--primary-light); color: var(--primary); width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

        /* Works Section */
        .bg-light { background-color: var(--white); }
        .works-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px; }
        .work-card { background-color: var(--white); border-radius: 15px; overflow: hidden; box-shadow: var(--shadow); transition: var(--transition); }
        .work-card:hover { transform: translateY(-15px); }
        .work-img { height: 220px; overflow: hidden; }
        .work-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .work-card:hover .work-img img { transform: scale(1.1); }
        .work-content { padding: 25px; }
        .work-content h3 { font-size: 1.5rem; margin-bottom: 15px; color: var(--dark); }

        /* Scroll Top */
        .scroll-to-top {
            position: fixed; bottom: 30px; right: 30px; width: 50px; height: 50px; background-color: var(--primary);
            color: var(--white); border-radius: 50%; display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: var(--transition); opacity: 0; visibility: hidden; z-index: 999;
        }
        .scroll-to-top.active { opacity: 1; visibility: visible; }
        .scroll-to-top:hover { background-color: var(--primary-dark); transform: translateY(-5px); }

        /* Responsive */
        @media (max-width: 992px) {
            .about-content { flex-direction: column; }
            .hero h1 { font-size: 3.2rem; }
        }
        @media (max-width: 768px) {
            .mobile-menu-btn { display: block; }
            .nav-links { position: fixed; top: 0; left: -100%; width: 80%; height: 100vh; background-color: var(--white); flex-direction: column; align-items: flex-start; padding: 100px 40px; transition: left 0.4s ease; box-shadow: 5px 0 15px rgba(0,0,0,0.1); }
            .nav-links.active { left: 0; }
            .nav-links li { margin: 15px 0; }
            .hero h1 { font-size: 2.5rem; }
            .features { grid-template-columns: 1fr; }
            section { padding: 70px 0; }
        }
    </style>
</head>
<body>
    <header id="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">
                    <i class="fas fa-utensils"></i> FoodShare
                </a>
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <ul class="nav-links" id="navLinks">
                    <li><a href="index.php">Home</a></li>
                    
                    <li><a href="login.php">LOGIN</a></li>
                    <li><a href="register.php" class="btn">Register</a></li>
                    <li><a href="admin/admin_login.php">ADMIN LOGIN</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Share Food, Save Lives</h1>
                <p>Join our mission to reduce food waste and feed those in need.</p>
                <div class="hero-btns">
                    <a href="register.php" class="btn btn-accent">Donate Now</a>
                    <a href="#works" class="btn btn-outline">Learn More</a>
                </div>
            </div>
        </div>
    </section>

    <section id="about" class="section-padding">
        <div class="container">
            <h2 class="section-title">About FoodShare</h2>
            <p class="section-subtitle">Bridging the gap between food surplus and hunger</p>
            <div class="about-content">
                <div class="about-img">
                    <img src="https://images.unsplash.com/photo-1461354464878-ad92f492a5a0?auto=format&fit=crop&w=1470&q=80" alt="About FoodShare">
                </div>
                <div class="about-text">
                    <h2>Our Mission</h2>
                    <p>FoodShare connects food donors with organizations that serve people in need. We ensure that good food doesn't go to waste.</p>
                    <div class="features">
                        <div class="feature-item">
                            <div class="feature-icon"><i class="fas fa-heart"></i></div>
                            <div><h4>Compassion</h4><p>Service with empathy.</p></div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon"><i class="fas fa-recycle"></i></div>
                            <div><h4>Reduce Waste</h4><p>Redirecting surplus food.</p></div>
                        </div>
                    </div>
                    <a href="#works" class="btn" style="margin-top: 30px;">See Our Work</a>
                </div>
            </div>
        </div>
    </section>

    <section id="works" class="bg-light section-padding">
        <div class="container">
            <h2 class="section-title">Our Works</h2>
            <p class="section-subtitle">Discover how we're making a difference</p>
            <div class="works-grid">
                <div class="work-card">
                    <div class="work-img">
                        <img src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=880&q=80" alt="Food Collection">
                    </div>
                    <div class="work-content">
                        <h3>Food Collection</h3>
                        <p>We collect surplus food from restaurants and events.</p>
                    </div>
                </div>
                <div class="work-card">
                    <div class="work-img">
                        <img src="https://images.unsplash.com/photo-1571902943202-507ec2618e8f?auto=format&fit=crop&w=1075&q=80" alt="Food Distribution">
                    </div>
                    <div class="work-content">
                        <h3>Distribution</h3>
                        <p>Our network ensures food reaches those in need.</p>
                    </div>
                </div>
                <div class="work-card">
                    <div class="work-img">
                        <img src="https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&w=1169&q=80" alt="Community Support">
                    </div>
                    <div class="work-content">
                        <h3>Community</h3>
                        <p>We provide regular meals to shelters and orphanages.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="scroll-to-top" id="scrollToTop">
        <i class="fas fa-chevron-up"></i>
    </div>

    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navLinks = document.getElementById('navLinks');
        
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
            mobileMenuBtn.innerHTML = navLinks.classList.contains('active') ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                if (navLinks.classList.contains('active')) {
                    navLinks.classList.remove('active');
                    mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
                }
                document.querySelector(this.getAttribute('href')).scrollIntoView({ behavior: 'smooth' });
            });
        });

        // Header scroll effect & Scroll to top visibility
        const header = document.getElementById('header');
        const scrollToTopBtn = document.getElementById('scrollToTop');

        window.addEventListener('scroll', function() {
            if (window.scrollY > 100) header.classList.add('scrolled');
            else header.classList.remove('scrolled');

            if (window.scrollY > 300) scrollToTopBtn.classList.add('active');
            else scrollToTopBtn.classList.remove('active');
        });
        
        scrollToTopBtn.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>