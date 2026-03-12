<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UlayaPay - Digital Payment Platform for Africa</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Flag Icons CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flag-icons@6.6.6/css/flag-icons.min.css">
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #7c3aed;
            --accent: #06b6d4;
            --dark: #0f172a;
            --light: #f8fafc;
            --success: #10b981;
            --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
            --gradient-accent: linear-gradient(135deg, var(--secondary), var(--accent));
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #ffffff;
            overflow-x: hidden;
        }

        /* Modern Navigation */
        .navbar {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95) !important;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .nav-link {
            font-weight: 500;
            color: var(--dark) !important;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 2px;
            background: var(--gradient);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 80%;
        }

        .btn-login {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            font-weight: 600;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: var(--gradient);
            border-color: transparent;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);
        }

        .btn-register {
            background: var(--gradient);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            transition: all 0.3s ease;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(124, 58, 237, 0.3);
        }

        /* Hero Section */
        .hero-section {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            overflow: hidden;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        }

        .hero-shape {
            position: absolute;
            top: 0;
            right: 0;
            width: 80%;
            height: 100%;
            background: var(--gradient);
            clip-path: polygon(100% 0, 100% 100%, 50% 100%, 80% 0);
            opacity: 0.05;
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero-badge {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(37, 99, 235, 0.2);
        }

        .hero-title {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1.2;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1.5rem;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            color: #4b5563;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .hero-stats {
            display: flex;
            gap: 3rem;
            margin-top: 3rem;
        }

        .stat-item h3 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0;
        }

        .stat-item p {
            color: #6b7280;
            font-weight: 500;
        }

        .hero-image {
            position: relative;
            z-index: 2;
        }

        .hero-image img {
            border-radius: 30px;
            box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.3);
            transform: perspective(1000px) rotateY(-15deg);
            transition: all 0.5s ease;
        }

        .hero-image:hover img {
            transform: perspective(1000px) rotateY(0deg);
        }

        .floating-card {
            position: absolute;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: float 3s ease-in-out infinite;
        }

        .floating-card-1 {
            top: 20%;
            left: -10%;
            animation-delay: 0s;
        }

        .floating-card-2 {
            bottom: 20%;
            right: -5%;
            animation-delay: 1.5s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        /* Features Section */
        .section-title {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-subtitle {
            color: var(--primary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .section-heading {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1rem;
        }

        .feature-card {
            background: white;
            padding: 2.5rem 2rem;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            height: 100%;
            border: 1px solid rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(37, 99, 235, 0.1);
        }

        .feature-card:hover::before {
            transform: scaleX(1);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .feature-icon i {
            font-size: 2.5rem;
            color: white;
        }

        .feature-card h4 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--dark);
        }

        .feature-card p {
            color: #6b7280;
            line-height: 1.6;
            margin-bottom: 0;
        }

        /* How It Works */
        .how-it-works {
            background: linear-gradient(135deg, #f8fafc 0%, #eef2f6 100%);
            position: relative;
            overflow: hidden;
        }

        .step-card {
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .step-number {
            width: 80px;
            height: 80px;
            background: var(--gradient);
            color: white;
            font-size: 2rem;
            font-weight: 700;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            position: relative;
            box-shadow: 0 20px 40px rgba(37, 99, 235, 0.3);
        }

        .step-connector {
            position: absolute;
            top: 40px;
            left: 60%;
            width: 80%;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            opacity: 0.3;
            z-index: 1;
        }

        .step-card h5 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--dark);
        }

        .step-card p {
            color: #6b7280;
            line-height: 1.6;
        }

        /* Countries Section */
        .countries-section {
            padding: 5rem 0;
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        }

        .country-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .country-card {
            background: white;
            border-radius: 20px;
            padding: 2rem 1rem;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
        }

        .country-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .country-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(37, 99, 235, 0.15);
            border-color: transparent;
        }

        .country-card:hover::before {
            transform: scaleX(1);
        }

        .country-flag {
            font-size: 4rem;
            margin-bottom: 1rem;
            filter: drop-shadow(0 10px 20px rgba(0, 0, 0, 0.1));
            transition: all 0.3s ease;
        }

        .country-card:hover .country-flag {
            transform: scale(1.1);
        }

        .country-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .country-code {
            display: inline-block;
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            border: 1px solid rgba(37, 99, 235, 0.2);
        }

        .country-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--gradient);
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            opacity: 0;
            transform: translateX(20px);
            transition: all 0.3s ease;
        }

        .country-card:hover .country-badge {
            opacity: 1;
            transform: translateX(0);
        }

        /* Leadership Section */
        .leadership-section {
            padding: 5rem 0;
            background: white;
        }

        .leader-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 30px;
            padding: 3rem 2rem;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
            height: 100%;
        }

        .leader-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(37, 99, 235, 0.15);
        }

        .leader-image {
            width: 200px;
            height: 200px;
            margin: 0 auto 2rem;
            border-radius: 50%;
            overflow: hidden;
            border: 5px solid transparent;
            background: var(--gradient);
            padding: 5px;
        }

        .leader-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid white;
        }

        .leader-name {
            font-size: 2rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .leader-title {
            font-size: 1.2rem;
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .leader-badge {
            display: inline-block;
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(37, 99, 235, 0.2);
        }

        .leader-quote {
            font-style: italic;
            color: #4b5563;
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            padding: 0 1rem;
        }

        .leader-social {
            display: flex;
            justify-content: center;
            gap: 1rem;
        }

        .leader-social a {
            width: 40px;
            height: 40px;
            background: rgba(37, 99, 235, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            transition: all 0.3s ease;
        }

        .leader-social a:hover {
            background: var(--gradient);
            color: white;
            transform: translateY(-5px);
        }

        /* About Section */
        .about-section {
            padding: 5rem 0;
            background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
        }

        .about-content {
            padding-right: 3rem;
        }

        .about-content h3 {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1.5rem;
            line-height: 1.3;
        }

        .about-content p {
            color: #4b5563;
            line-height: 1.8;
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
        }

        .about-stats {
            display: flex;
            gap: 3rem;
            margin-top: 2rem;
        }

        .about-stat-item {
            text-align: center;
        }

        .about-stat-item .number {
            font-size: 2.5rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
        }

        .about-stat-item .label {
            color: #6b7280;
            font-weight: 500;
            margin-top: 0.5rem;
        }

        .about-image {
            position: relative;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.1);
        }

        .about-image img {
            width: 100%;
            height: auto;
            transition: all 0.5s ease;
        }

        .about-image:hover img {
            transform: scale(1.05);
        }

        .about-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient);
            opacity: 0.1;
            z-index: 1;
        }

        /* CTA Section */
        .cta-section {
            background: var(--gradient);
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 80%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            transform: rotate(30deg);
        }

        .cta-content {
            position: relative;
            z-index: 2;
            padding: 5rem 0;
        }

        .cta-title {
            font-size: 3rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1.5rem;
        }

        .cta-subtitle {
            font-size: 1.2rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 2.5rem;
        }

        .btn-cta {
            background: white;
            color: var(--primary);
            font-weight: 600;
            padding: 1rem 3rem;
            border-radius: 50px;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-cta:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            color: var(--secondary);
        }

        /* Footer */
        .footer {
            background: var(--dark);
            color: white;
            padding: 5rem 0 2rem;
        }

        .footer-brand {
            font-size: 2rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
            display: inline-block;
        }

        .footer-text {
            color: #94a3b8;
            line-height: 1.8;
            margin-bottom: 2rem;
        }

        .social-links {
            display: flex;
            gap: 1rem;
        }

        .social-link {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: all 0.3s ease;
        }

        .social-link:hover {
            background: var(--gradient);
            transform: translateY(-5px);
            color: white;
        }

        .footer-links h5 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: white;
        }

        .footer-links ul {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 0.8rem;
        }

        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .footer-links a:hover {
            color: white;
            padding-left: 5px;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 4rem;
            padding-top: 2rem;
            text-align: center;
            color: #94a3b8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-stats {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .step-connector {
                display: none;
            }
            
            .cta-title {
                font-size: 2rem;
            }
            
            .floating-card {
                display: none;
            }

            .about-content {
                padding-right: 0;
                margin-bottom: 3rem;
            }

            .about-stats {
                flex-direction: column;
                gap: 1.5rem;
            }

            .country-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">UlayaPay</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#how-it-works">How It Works</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#countries">Countries</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#leadership">Leadership</a>
                    </li>
                </ul>
                <div class="d-flex gap-2">
                    <a href="login.php" class="btn btn-login">Login</a>
                    <a href="register.php" class="btn btn-register">Get Started</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-shape"></div>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content" data-aos="fade-right" data-aos-duration="1000">
                    <span class="hero-badge">
                        <i class="fas fa-shield-alt me-2"></i>Trusted by 50,000+ Users
                    </span>
                    <h1 class="hero-title">
                        Send, Receive & Exchange Money Across Africa
                    </h1>
                    <p class="hero-subtitle">
                        The modern digital payment platform for Southern and Eastern Africa. Support for MWK, USD, and local currencies with seamless mobile money integration.
                    </p>
                    <div class="d-flex gap-3 mb-4">
                        <a href="register.php" class="btn btn-register btn-lg px-5 py-3">
                            <i class="fas fa-user-plus me-2"></i>Open Free Account
                        </a>
                        <a href="#features" class="btn btn-login btn-lg px-5 py-3">
                            <i class="fas fa-play-circle me-2"></i>Learn More
                        </a>
                    </div>
                    <div class="hero-stats">
                        <div class="stat-item">
                            <h3>50K+</h3>
                            <p>Active Users</p>
                        </div>
                        <div class="stat-item">
                            <h3>100K+</h3>
                            <p>Transactions</p>
                        </div>
                        <div class="stat-item">
                            <h3>24/7</h3>
                            <p>Support</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 hero-image" data-aos="fade-left" data-aos-duration="1000">
                    <div class="position-relative">
                        <img src="https://images.unsplash.com/photo-1563013544-824ae1b704d3?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80" alt="UlayaPay App" class="img-fluid">
                        
                        <div class="floating-card floating-card-1">
                            <div class="bg-success bg-opacity-10 p-3 rounded-circle">
                                <i class="fas fa-check-circle text-success fa-2x"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold">Instant Transfer</h6>
                                <small class="text-muted">Under 30 seconds</small>
                            </div>
                        </div>
                        
                        <div class="floating-card floating-card-2">
                            <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                                <i class="fas fa-shield-alt text-primary fa-2x"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold">Secure & Safe</h6>
                                <small class="text-muted">256-bit encryption</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <span class="section-subtitle">Why Choose Us</span>
                <h2 class="section-heading">Everything You Need in One Platform</h2>
                <p class="text-muted">Experience the future of digital payments with our comprehensive feature set</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <h4>Multi-Currency Wallet</h4>
                        <p>Hold and manage multiple currencies including MWK, USD, ZAR, and more in one secure place with real-time balance updates.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4>Mobile Money Integration</h4>
                        <p>Seamlessly connect with Airtel Money, TNM Mpamba, M-Pesa, and other mobile money services for easy deposits and withdrawals.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h4>Instant Currency Exchange</h4>
                        <p>Convert between currencies at competitive rates with real-time exchange rates and zero hidden fees.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h4>Lightning Fast Transfers</h4>
                        <p>Send and receive money instantly to any UlayaPay user with just a few clicks, 24/7, 365 days a year.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4>Transaction History</h4>
                        <p>Track all your transactions with detailed history, filters, and export options for easy record keeping.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>24/7 Customer Support</h4>
                        <p>Get help anytime with our dedicated support team available via chat, email, and phone round the clock.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="how-it-works py-5">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <span class="section-subtitle">Simple Process</span>
                <h2 class="section-heading">Get Started in 4 Easy Steps</h2>
                <p class="text-muted">Join UlayaPay today and start managing your money smarter</p>
            </div>
            <div class="row position-relative">
                <div class="step-connector d-none d-md-block"></div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="step-card">
                        <div class="step-number">1</div>
                        <h5>Create Account</h5>
                        <p>Sign up in minutes with your email and phone number. Free and no hidden fees.</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="step-card">
                        <div class="step-number">2</div>
                        <h5>Add Funds</h5>
                        <p>Deposit via mobile money, bank transfer, or card. Funds available instantly.</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="step-card">
                        <div class="step-number">3</div>
                        <h5>Send & Receive</h5>
                        <p>Transfer money instantly to other users with just their email or phone number.</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="fade-up" data-aos-delay="400">
                    <div class="step-card">
                        <div class="step-number">4</div>
                        <h5>Withdraw Anytime</h5>
                        <p>Withdraw to your mobile money or bank account whenever you need cash.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Countries Section -->
    <section id="countries" class="countries-section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <span class="section-subtitle">Global Reach</span>
                <h2 class="section-heading">Countries We Serve</h2>
                <p class="text-muted">Send and receive money across borders with ease</p>
            </div>
            
            <div class="country-grid">
                <!-- Malawi -->
                <div class="country-card" data-aos="zoom-in" data-aos-delay="100">
                    <span class="country-badge">Active</span>
                    <div class="country-flag">
                        <span class="fi fi-mw"></span>
                    </div>
                    <h3 class="country-name">Malawi</h3>
                    <p class="country-code">MWK</p>
                    <small class="text-muted">Lilongwe, Blantyre, Mzuzu</small>
                </div>

                <!-- South Africa -->
                <div class="country-card" data-aos="zoom-in" data-aos-delay="150">
                    <span class="country-badge">Active</span>
                    <div class="country-flag">
                        <span class="fi fi-za"></span>
                    </div>
                    <h3 class="country-name">South Africa</h3>
                    <p class="country-code">ZAR</p>
                    <small class="text-muted">Johannesburg, Cape Town, Durban</small>
                </div>

                <!-- Zambia -->
                <div class="country-card" data-aos="zoom-in" data-aos-delay="200">
                    <span class="country-badge">Active</span>
                    <div class="country-flag">
                        <span class="fi fi-zm"></span>
                    </div>
                    <h3 class="country-name">Zambia</h3>
                    <p class="country-code">ZMW</p>
                    <small class="text-muted">Lusaka, Kitwe, Ndola</small>
                </div>

                <!-- Mozambique -->
                <div class="country-card" data-aos="zoom-in" data-aos-delay="250">
                    <span class="country-badge">Active</span>
                    <div class="country-flag">
                        <span class="fi fi-mz"></span>
                    </div>
                    <h3 class="country-name">Mozambique</h3>
                    <p class="country-code">MZN</p>
                    <small class="text-muted">Maputo, Beira, Nampula</small>
                </div>

                <!-- Tanzania -->
                <div class="country-card" data-aos="zoom-in" data-aos-delay="300">
                    <span class="country-badge">Active</span>
                    <div class="country-flag">
                        <span class="fi fi-tz"></span>
                    </div>
                    <h3 class="country-name">Tanzania</h3>
                    <p class="country-code">TZS</p>
                    <small class="text-muted">Dar es Salaam, Arusha, Zanzibar</small>
                </div>

                <!-- Eswatini (Swaziland) -->
                <div class="country-card" data-aos="zoom-in" data-aos-delay="350">
                    <span class="country-badge">Active</span>
                    <div class="country-flag">
                        <span class="fi fi-sz"></span>
                    </div>
                    <h3 class="country-name">Eswatini</h3>
                    <p class="country-code">SZL</p>
                    <small class="text-muted">Mbabane, Manzini</small>
                </div>

                <!-- United Kingdom -->
                <div class="country-card" data-aos="zoom-in" data-aos-delay="400">
                    <span class="country-badge">Active</span>
                    <div class="country-flag">
                        <span class="fi fi-gb"></span>
                    </div>
                    <h3 class="country-name">United Kingdom</h3>
                    <p class="country-code">GBP</p>
                    <small class="text-muted">London, Manchester, Birmingham</small>
                </div>

                <!-- United States -->
                <div class="country-card" data-aos="zoom-in" data-aos-delay="450">
                    <span class="country-badge">Active</span>
                    <div class="country-flag">
                        <span class="fi fi-us"></span>
                    </div>
                    <h3 class="country-name">United States</h3>
                    <p class="country-code">USD</p>
                    <small class="text-muted">New York, Washington DC, Texas</small>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="about-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <div class="about-content">
                        <span class="section-subtitle">Our Story</span>
                        <h3>Revolutionizing Digital Payments Across Borders</h3>
                        <p>Founded by <strong>Mr. Luke Ulaya</strong>, UlayaPay was born from a vision to make cross-border payments simple, fast, and accessible to everyone in Southern and Eastern Africa. With years of experience in fintech and a deep understanding of the African market, Luke identified the need for a payment platform that truly understands local needs and connects Africa with the world.</p>
                        <p>Under the exceptional leadership of our Chief Marketing Officer, <strong>Mr. Gerge Gwazayani</strong>, we've grown to serve over 50,000 users across the continent. Gerge's expertise in African markets and innovative marketing strategies has helped us connect with communities and businesses, making digital payments accessible to all. His vision for financial inclusion has been instrumental in our expansion to 8 countries.</p>
                        <div class="about-stats">
                            <div class="about-stat-item">
                                <div class="number">2023</div>
                                <div class="label">Founded</div>
                            </div>
                            <div class="about-stat-item">
                                <div class="number">8</div>
                                <div class="label">Countries</div>
                            </div>
                            <div class="about-stat-item">
                                <div class="number">50K+</div>
                                <div class="label">Users</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="about-image">
                        <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80" alt="UlayaPay Team" class="img-fluid">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Leadership Section -->
    <section id="leadership" class="leadership-section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <span class="section-subtitle">Our Leadership</span>
                <h2 class="section-heading">Meet the Visionaries Behind UlayaPay</h2>
                <p class="text-muted">Dedicated leaders driving innovation in African fintech</p>
            </div>
            
            <div class="row justify-content-center g-4">
                <!-- Luke Ulaya - Founder & Owner -->
                <div class="col-md-6 col-lg-5" data-aos="fade-up" data-aos-delay="100">
                    <div class="leader-card">
                        <div class="leader-image">
                            <img src="httr.me/api/portraits/men/42.jpg" alt="Luke Ulaya">
                        </div>
                        <h3 class="leader-name">Luke Ulaya</h3>
                        <div class="leader-title">Founder & Owner</div>
                        <span class="leader-badge">CEO & Visionary</span>
                        <p class="leader-quote">"Our mission is to create a financially inclusive Africa where sending money across borders is as easy as sending a text message."</p>
                        <div class="leader-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fas fa-envelope"></i></a>
                        </div>
                    </div>
                </div>

                <!-- Gerge Gwazayani - Chief Marketing Officer -->
                <div class="col-md-6 col-lg-5" data-aos="fade-up" data-aos-delay="200">
                    <div class="leader-card">
                        <div class="leader-image">
                            <img src="http/api/portraits/men/52.jpg" alt="Gerge Gwazayani">
                        </div>
                        <h3 class="leader-name">Gerge Gwazayani</h3>
                        <div class="leader-title">Chief Marketing Officer</div>
                        <span class="leader-badge">CMO & Growth Strategist</span>
                        <p class="leader-quote">"We're not just building a payment platform; we're building bridges between communities and creating economic opportunities across borders."</p>
                        <div class="leader-social">
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fas fa-envelope"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <span class="section-subtitle">Testimonials</span>
                <h2 class="section-heading">What Our Users Say</h2>
                <p class="text-muted">Trusted by thousands across Africa and beyond</p>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card border-0 shadow-sm h-100 p-4">
                        <div class="d-flex gap-2 text-warning mb-3">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="mb-4">"UlayaPay has transformed how I do business. Sending money to suppliers across borders is now instant and affordable. Luke Ulaya's vision is truly remarkable!"</p>
                        <div class="d-flex align-items-center">
                            <img src="https://randomuser.me/api/portraits/wjpg" alt="User" class="rounded-circle me-3" width="50">
                            <div>
                                <h6 class="mb-0 fw-bold">Grace Mwale</h6>
                                <small class="text-muted">Business Owner, Malawi</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card border-0 shadow-sm h-100 p-4">
                        <div class="d-flex gap-2 text-warning mb-3">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="mb-4">"The mobile money integration is seamless. I can deposit from my Airtel Money account and send to family in the UK instantly. Gerge Gwazayani's marketing team provides excellent support!"</p>
                        <div class="d-flex align-items-center">
                            <img src="https://randomuser.ts/men/32.jpg" alt="User" class="rounded-circle me-3" width="50">
                            <div>
                                <h6 class="mb-0 fw-bold">James Omondi</h6>
                                <small class="text-muted">Freelancer, Kenya</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card border-0 shadow-sm h-100 p-4">
                        <div class="d-flex gap-2 text-warning mb-3">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="mb-4">"Best exchange rates I've found for converting MWK to USD. The process is quick and customer support is excellent. UlayaPay is truly connecting Africa with the world."</p>
                        <div class="d-flex align-items-center">
                            <img src="https/api/portraits/women/68.jpg" alt="User" class="rounded-circle me-3" width="50">
                            <div>
                                <h6 class="mb-0 fw-bold">Thandi Nkosi</h6>
                                <small class="text-muted">Trader, South Africa</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content text-center">
                <h2 class="cta-title" data-aos="fade-up">Ready to Get Started?</h2>
                <p class="cta-subtitle" data-aos="fade-up" data-aos-delay="100">Join thousands of users across Africa using UlayaPay for their digital payments</p>
                <a href="register.php" class="btn btn-cta btn-lg" data-aos="fade-up" data-aos-delay="200">
                    <i class="fas fa-rocket me-2"></i>Create Your Free Account
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <a href="index.php" class="footer-brand">UlayaPay</a>
                    <p class="footer-text">Digital payment platform for Southern and Eastern Africa. Making cross-border payments simple, fast, and affordable. Founded by Luke Ulaya.</p>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-4 footer-links">
                    <h5>Quick Links</h5>
                    <ul>
                        <li><a href="#features">Features</a></li>
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="#countries">Countries</a></li>
                        <li><a href="#about">About Us</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-4 mb-4 footer-links">
                    <h5>Support</h5>
                    <ul>
                        <li><a href="#">FAQ</a></li>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-4 mb-4 footer-links">
                    <h5>Contact Info</h5>
                    <ul class="list-unstyled">
                        <li class="d-flex align-items-center mb-3">
                            <i class="fas fa-envelope me-3 text-primary"></i>
                            <span>luke.ulaya@ulayapay.com</span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="fas fa-envelope me-3 text-primary"></i>
                            <span>gerge.gwazayani@ulayapay.com</span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="fas fa-phone-alt me-3 text-primary"></i>
                            <span>+265 1 234 5678</span>
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="fas fa-map-marker-alt me-3 text-primary"></i>
                            <span>Lilongwe, Malawi</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="mb-0">&copy; 2024 UlayaPay. All rights reserved. Founded by Luke Ulaya | CMO: Gerge Gwazayani. Making African payments borderless.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            once: true,
            duration: 800,
            offset: 100
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Navbar background change on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(255, 255, 255, 0.98)';
                navbar.style.boxShadow = '0 4px 30px rgba(0, 0, 0, 0.1)';
            } else {
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
                navbar.style.boxShadow = '0 4px 30px rgba(0, 0, 0, 0.1)';
            }
        });

        // Counter animation for stats
        function animateValue(element, start, end, duration) {
            const range = end - start;
            const increment = end > start ? 1 : -1;
            const stepTime = Math.abs(Math.floor(duration / range));
            let current = start;
            
            const timer = setInterval(() => {
                current += increment;
                element.textContent = current + (element.textContent.includes('K') ? 'K+' : '');
                if (current == end) {
                    clearInterval(timer);
                }
            }, stepTime);
        }

        // Start counter animation when stats are in view
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const stats = document.querySelectorAll('.stat-item h3');
                    stats.forEach(stat => {
                        const value = parseInt(stat.textContent);
                        if (stat.textContent.includes('K')) {
                            animateValue(stat, 0, 50, 2000);
                        } else {
                            animateValue(stat, 0, 100, 2000);
                        }
                    });
                    observer.disconnect();
                }
            });
        });

        observer.observe(document.querySelector('.hero-stats'));
    </script>
</body>
</html>