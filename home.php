<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academia de San Martin</title>
    <link rel="icon" href="assets/images/logoadsm.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Exact styles matching Next.js landing page */
        .typewriter {
            overflow: hidden;
            border-right: .15em solid orange;
            white-space: nowrap;
            margin: 0 auto;
            letter-spacing: .15em;
            animation: typing 3.5s steps(40, end), blink-caret .75s step-end infinite;
        }
        
        @keyframes typing {
            from { width: 0 }
            to { width: 100% }
        }
        
        @keyframes blink-caret {
            from, to { border-color: transparent }
            50% { border-color: orange; }
        }
        
        .fade-in {
            animation: fadeIn 0.6s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        /* Hero background matching Next.js */
        .hero-section {
            background-image: url('assets/images/hero.jpg');
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        .hero-overlay {
            background: linear-gradient(135deg, rgba(30, 58, 138, 0.8) 0%, rgba(30, 64, 175, 0.5) 100%);
            backdrop-filter: blur(1px);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header - Exact match to Next.js Header component -->
    <header class="fixed top-0 left-0 right-0 z-40 border-b border-gray-200 bg-white text-gray-900 shadow-sm">
        <div class="flex items-center justify-between h-16">
            <!-- Left: Brand -->
            <div class="flex items-center gap-2 sm:gap-3 md:gap-4 pl-2 sm:pl-4 md:pl-6 lg:pl-8">
                <a href="home.php" class="flex items-center gap-2 no-underline">
                    <img src="assets/images/logo2.png" alt="School Logo 2" class="w-10 h-10 rounded-md object-contain">
                    <span class="flex-1 text-center md:text-left font-semibold truncate" style="font-size: clamp(14px, 2.5vw, 20px);">
                        Multifunctional Classroom Management Tool
                    </span>
                </a>
            </div>
            
            <!-- Right: Navigation + Actions -->
            <div class="flex items-center gap-6">
                <nav class="hidden md:flex items-center space-x-6" role="navigation">
                    <button onclick="openModal('aboutModal')" class="text-base font-medium hover:text-gray-900 transition cursor-pointer">About</button>
                    <button onclick="openModal('helpModal')" class="text-base font-medium hover:text-gray-900 transition cursor-pointer">Help</button>
                    <button onclick="openModal('contactModal')" class="text-base font-medium hover:text-gray-900 transition cursor-pointer">Contact</button>
                    <?php
                    session_start();
                    if (isset($_SESSION['user_id'])) {
                        echo '<a href="logout.php" class="text-base font-medium text-red-600 hover:text-red-700 transition">Logout</a>';
                        echo '<a href="admin-dashboard.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Dashboard</a>';
                    } else {
                        echo '<a href="login.php" class="text-base font-medium hover:text-gray-900 transition">Login</a>';
                    }
                    ?>
                </nav>
                
                <!-- Mobile Menu Button -->
                <div class="flex items-center gap-3 mr-1.5">
                    <div class="md:hidden">
                        <button id="mobileMenuBtn" class="inline-flex items-center justify-center p-2 rounded-md hover:bg-gray-100">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Mobile Menu -->
        <div id="mobileMenu" class="hidden md:hidden border-t border-gray-200 bg-white">
            <div class="px-4 py-3 space-y-2">
                <button onclick="openModal('aboutModal')" class="w-full text-left px-3 py-2 rounded-md hover:bg-gray-50">About</button>
                <button onclick="openModal('helpModal')" class="w-full text-left px-3 py-2 rounded-md hover:bg-gray-50">Help</button>
                <button onclick="openModal('contactModal')" class="w-full text-left px-3 py-2 rounded-md hover:bg-gray-50">Contact</button>
                <?php
                if (isset($_SESSION['user_id'])) {
                    echo '<a href="logout.php" class="w-full inline-block"><span class="w-full text-left px-3 py-2 rounded-md hover:bg-red-50 text-base text-red-600">Logout</span></a>';
                    echo '<a href="admin-dashboard.php" class="w-full inline-block"><span class="w-full text-center px-3 py-2 rounded-md bg-blue-600 text-white text-base">Dashboard</span></a>';
                } else {
                    echo '<a href="login.php" class="w-full inline-block"><span class="w-full text-left px-3 py-2 rounded-md hover:bg-gray-50 text-base">Login</span></a>';
                }
                ?>
            </div>
        </div>
    </header>

    <!-- HERO Section - Exact match to Next.js LandingPage -->
    <main>
        <section class="hero-section relative min-h-screen flex items-center justify-center bg-cover bg-center">
            <!-- Overlay matching Next.js gradient -->
            <div class="hero-overlay absolute inset-0 z-0"></div>
            
            <div class="relative z-10 px-6 py-24 max-w-6xl text-white text-center flex flex-col items-center gap-3 sm:gap-3 md:gap-4 lg:gap-5 xl:gap-6 fade-in">
                <img src="assets/images/logoadsm-removebg-preview.png" alt="Academia de San Martin logo" class="h-28 sm:h-35 md:h-36 lg:h-40 xl:h-44 w-auto max-w-[95%]">
                
                <h1 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold leading-snug drop-shadow-sm">
                    Academia de San Martin
                </h1>
                
                <p class="max-w-3xl mx-auto text-base sm:text-lg md:text-xl text-blue-50/90 leading-relaxed">
                    Empowering students, teachers, and administrators with digital tools to manage academic performance, attendance, and progress.
                </p>
                
                <div class="mt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="login.php" class="inline-flex items-center justify-center px-6 py-4 rounded-lg bg-blue-600 text-white text-base font-semibold shadow-md hover:shadow-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition">
                        Get started
                    </a>
                    <a href="#cards" class="inline-flex items-center justify-center px-6 py-4 rounded-lg bg-white/10 text-white border border-white/10 hover:bg-white/20 transition text-base">
                        Learn more
                    </a>
                </div>
            </div>
        </section>

        <!-- CARDS Section - Exact match to Next.js LandingCards -->
        <div id="cards" class="bg-gray-50/70 relative min-h-[50vh] sm:min-h-[60vh] lg:min-h-[70vh]">
            <section class="py-10 px-4 max-w-7xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- About the System -->
                    <div class="bg-white rounded-lg shadow-sm p-6 fade-in">
                        <div class="card-body">
                            <h2 class="card-title text-gray-800">About the System</h2>
                            <p class="text-gray-600 text-sm">
                                The Multifunctional Classroom Management Tool (MCMT) helps Academia de San Martin securely manage and streamline academic evaluation. Teachers encode grades and attendance, students view progress, and admins monitor records in real time.
                            </p>
                        </div>
                    </div>

                    <!-- Features Overview -->
                    <div class="bg-white rounded-lg shadow-sm p-6 fade-in" style="animation-delay: 0.1s;">
                        <div class="card-body">
                            <h2 class="card-title text-gray-800">Features Overview</h2>

                            <ul class="space-y-4 text-gray-600 text-sm">
                                <!-- Grade Tracking -->
                                <li class="flex gap-3 items-start">
                                    <i class="bi bi-bar-chart-line-fill text-blue-600 fs-5 mt-1"></i>
                                    <div>
                                        <strong>Grade Tracking:</strong>
                                        View and manage quarterly or yearly grades
                                    </div>
                                </li>

                                <!-- Attendance Monitoring -->
                                <li class="flex gap-3 items-start">
                                    <i class="bi bi-calendar-check-fill text-blue-600 fs-5 mt-1"></i>
                                    <div>
                                        <strong>Attendance Monitoring:</strong>
                                        Record and review attendance data with summaries
                                    </div>
                                </li>

                                <!-- Report Generation -->
                                <li class="flex gap-3 items-start">
                                    <i class="bi bi-file-earmark-text-fill text-blue-600 fs-5 mt-1"></i>
                                    <div>
                                        <strong>Report Generation:</strong>
                                        Printable performance and attendance reports
                                    </div>
                                </li>

                                <!-- Secure Login -->
                                <li class="flex gap-3 items-start">
                                    <i class="bi bi-shield-lock-fill text-blue-600 fs-5 mt-1"></i>
                                    <div>
                                        <strong>Secure Login:</strong>
                                        Role-based access for Admin, Teacher, and Student
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Contact & Support -->
                    <div class="bg-white rounded-lg shadow-sm p-6 fade-in" style="animation-delay: 0.2s;">
                        <div class="card-body">
                            <h2 class="card-title text-gray-800">Contact & Support</h2>

                            <ul class="space-y-4 text-gray-600 text-sm">
                                <!-- Address -->
                                <li class="flex gap-3 items-start">
                                    <i class="bi bi-geo-alt-fill text-blue-600 fs-6 mt-1"></i>
                                    <div>
                                        <strong>Address:</strong> Poblacion, Daanbantayan, Cebu
                                    </div>
                                </li>

                                <!-- Phone -->
                                <li class="flex gap-3 items-start">
                                    <i class="bi bi-telephone-fill text-blue-600 fs-6 mt-1"></i>
                                    <div>
                                        <strong>Phone:</strong> (032) 123-4567
                                    </div>
                                </li>

                                <!-- Email -->
                                <li class="flex gap-3 items-start">
                                    <i class="bi bi-envelope-fill text-blue-600 fs-6 mt-1"></i>
                                    <div>
                                        <strong>Email:</strong> adsm@school.edu.ph
                                    </div>
                                </li>

                                <!-- Office Hours -->
                                <li class="flex gap-3 items-start">
                                    <i class="bi bi-clock-fill text-blue-600 fs-6 mt-1"></i>
                                    <div>
                                        <strong>Office Hours:</strong> Mon–Fri, 7:00 AM – 4:00 PM
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <!-- Announcements -->
                    <div class="bg-white rounded-lg shadow-sm p-6 fade-in" style="animation-delay: 0.3s;">
                        <div class="card-body">
                            <h2 class="card-title text-gray-800">Announcements</h2>
                            <p class="text-gray-600 text-sm">
                                School notices, login issues, upcoming events.
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>



    <!-- Footer - Matching Next.js Footer component -->
    <footer id="footer" class="hidden fixed bottom-0 w-full z-50 border-t bg-gray-100 py-4 text-center text-sm text-gray-600">
        <div class="mx-auto max-w-3xl px-4">
            <p>&copy; 2025 Academia de San Martin. All rights reserved.</p>
        </div>
    </footer>

    <!-- Modals -->
    <!-- About Modal -->
    <div id="aboutModal" class="fixed inset-0 bg-black bg-opacity-60 z-50 hidden items-center justify-center backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl max-w-3xl mx-4 overflow-hidden transform transition-all">
            <!-- Header with gradient -->
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 px-8 py-6">
                <div class="flex justify-between items-center">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-white">About Academia de San Martin</h2>
                            <p class="text-blue-100 text-sm">Excellence in Education Since 1985</p>
                        </div>
                    </div>
                    <button onclick="closeModal('aboutModal')" class="text-white/80 hover:text-white transition-colors p-2 hover:bg-white/10 rounded-full">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-8">
                <div class="space-y-6">
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 mb-2">Our Mission</h3>
                            <p class="text-gray-600">Academia de San Martin is a leading educational institution located in Daanbantayan, Cebu, committed to providing quality education and fostering academic excellence.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 mb-2">Digital Innovation</h3>
                            <p class="text-gray-600">Our comprehensive classroom management system empowers educators, students, and administrators with digital tools to enhance the learning experience and streamline academic processes.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-purple-600" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 mb-2">Future Ready</h3>
                            <p class="text-gray-600">We believe in leveraging technology to create better educational outcomes and prepare our students for the digital future.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Stats -->
                <div class="mt-8 grid grid-cols-3 gap-4 pt-6 border-t border-gray-200">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600">70+</div>
                        <div class="text-sm text-gray-500">Students</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600">10+</div>
                        <div class="text-sm text-gray-500">Teachers</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-purple-600">40+</div>
                        <div class="text-sm text-gray-500">Years</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Help Modal -->
    <div id="helpModal" class="fixed inset-0 bg-black bg-opacity-60 z-50 hidden items-center justify-center backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl max-w-3xl mx-4 overflow-hidden transform transition-all">
            <!-- Header -->
            <div class="bg-gradient-to-r from-green-600 to-teal-600 px-8 py-6">
                <div class="flex justify-between items-center">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-white">Help & Support</h2>
                            <p class="text-green-100 text-sm">Get started with our platform</p>
                        </div>
                    </div>
                    <button onclick="closeModal('helpModal')" class="text-white/80 hover:text-white transition-colors p-2 hover:bg-white/10 rounded-full">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-8">
                <div class="space-y-8">

                    <!-- Quick Guide Cards -->
                    <div class="grid md:grid-cols-3 gap-4">
                        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                            <i class="bi bi-speedometer2 text-blue-600 fs-4"></i>
                            <h4 class="font-semibold text-blue-900 mt-2">Dashboard</h4>
                            <p class="text-sm text-blue-700">
                                View summaries of grades, attendance, and recent activity.
                            </p>
                        </div>

                        <div class="bg-green-50 border border-green-200 rounded-xl p-4">
                            <i class="bi bi-pencil-square text-green-600 fs-4"></i>
                            <h4 class="font-semibold text-green-900 mt-2">Data Management</h4>
                            <p class="text-sm text-green-700">
                                Encode grades, update attendance, and manage records.
                            </p>
                        </div>

                        <div class="bg-purple-50 border border-purple-200 rounded-xl p-4">
                            <i class="bi bi-shield-check text-purple-600 fs-4"></i>
                            <h4 class="font-semibold text-purple-900 mt-2">Security</h4>
                            <p class="text-sm text-purple-700">
                                Role-based access ensures data privacy and protection.
                            </p>
                        </div>
                    </div>

                    <!-- Role Guide -->
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="bi bi-people-fill text-blue-600 mr-2"></i>
                            Role-Based Access
                        </h3>

                        <div class="grid md:grid-cols-3 gap-4">
                            <div class="bg-white border rounded-lg p-4 shadow-sm">
                                <i class="bi bi-person-gear text-gray-700 fs-5"></i>
                                <h4 class="font-semibold mt-2">Administrator</h4>
                                <p class="text-sm text-gray-600">
                                    Manages users, approves records, and oversees system operations.
                                </p>
                            </div>

                            <div class="bg-white border rounded-lg p-4 shadow-sm">
                                <i class="bi bi-person-badge text-gray-700 fs-5"></i>
                                <h4 class="font-semibold mt-2">Teacher</h4>
                                <p class="text-sm text-gray-600">
                                    Records grades, monitors attendance, and generates reports.
                                </p>
                            </div>

                            <div class="bg-white border rounded-lg p-4 shadow-sm">
                                <i class="bi bi-mortarboard text-gray-700 fs-5"></i>
                                <h4 class="font-semibold mt-2">Student</h4>
                                <p class="text-sm text-gray-600">
                                    Views academic performance and attendance records.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Support Box -->
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-5 flex items-start gap-3">
                        <i class="bi bi-headset text-red-600 fs-4 mt-1"></i>
                        <div>
                            <h4 class="font-semibold text-gray-900">Need Help?</h4>
                            <p class="text-sm text-gray-600">
                                For login issues, missing records, or system concerns,
                                please contact the school administrator or system support
                                during office hours.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

        <!-- Contact Modal -->
        <div id="contactModal" class="fixed inset-0 bg-black bg-opacity-60 z-50 hidden items-center justify-center backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-3xl mx-4 overflow-hidden transform transition-all">

                <!-- Header -->
                <div class="bg-gradient-to-r from-orange-600 to-red-600 px-8 py-6">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                                <i class="bi bi-envelope-fill text-white fs-4"></i>
                            </div>
                            <div>
                                <h2 class="text-2xl font-bold text-white">Contact Us</h2>
                                <p class="text-orange-100 text-sm">Official school contact information</p>
                            </div>
                        </div>
                        <button onclick="closeModal('contactModal')" class="text-white/80 hover:text-white p-2 hover:bg-white/10 rounded-full">
                            <i class="bi bi-x-lg fs-5"></i>
                        </button>
                    </div>
                </div>

                <!-- Content -->
                <div class="p-8">
                    <div class="grid md:grid-cols-2 gap-8">

                        <!-- Contact Information -->
                        <div class="space-y-6">

                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                    <i class="bi bi-geo-alt-fill text-blue-600"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900">Address</h3>
                                    <p class="text-gray-600 text-sm">
                                        Academia de San Martin<br>
                                        Poblacion, Daanbantayan<br>
                                        Cebu, Philippines
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                    <i class="bi bi-envelope-fill text-green-600"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900">Email</h3>
                                    <p class="text-gray-600 text-sm">
                                        info@adsm.edu.ph<br>
                                        support@adsm.edu.ph
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                                    <i class="bi bi-telephone-fill text-purple-600"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900">Phone</h3>
                                    <p class="text-gray-600 text-sm">
                                        (032) 123-4567<br>
                                        +63 917 123 4567
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                                    <i class="bi bi-clock-fill text-orange-600"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900">Office Hours</h3>
                                    <p class="text-gray-600 text-sm">
                                        Monday – Friday<br>
                                        7:00 AM – 4:00 PM
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Form -->
                        <div class="bg-gray-50 rounded-xl p-6">
                            <h3 class="font-semibold text-gray-900 mb-2">Send a Message</h3>
                            <p class="text-sm text-gray-600 mb-4">
                                Submit your concern and the school administration will respond accordingly.
                            </p>

                            <form class="space-y-4">
                                <input type="text" placeholder="Your Name"
                                    class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-orange-500">

                                <input type="email" placeholder="Your Email"
                                    class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-orange-500">

                                <textarea rows="4" placeholder="Your Message"
                                    class="w-full px-4 py-3 border rounded-lg resize-none focus:ring-2 focus:ring-orange-500"></textarea>

                                <button type="submit"
                                    class="w-full bg-gradient-to-r from-orange-600 to-red-600 text-white py-3 rounded-lg hover:from-orange-700 hover:to-red-700 transition">
                                    Submit Inquiry
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    <script>
        // Mobile menu toggle - matching Next.js behavior
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        });
        
        // Footer scroll behavior - matching Next.js Footer component
        function handleScroll() {
            const scrollY = window.scrollY;
            const windowHeight = window.innerHeight;
            const documentHeight = document.body.scrollHeight;
            const footer = document.getElementById('footer');
            
            if (scrollY + windowHeight >= documentHeight - 10) {
                footer.classList.remove('hidden');
            } else {
                footer.classList.add('hidden');
            }
        }
        
        window.addEventListener('scroll', handleScroll);

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
            document.getElementById(modalId).classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
            document.getElementById(modalId).classList.remove('flex');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('bg-black')) {
                const modals = ['aboutModal', 'helpModal', 'contactModal'];
                modals.forEach(modalId => {
                    closeModal(modalId);
                });
            }
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
<script src="assets/js/mobile-responsive-all.js"></script>
</body>
</html>
