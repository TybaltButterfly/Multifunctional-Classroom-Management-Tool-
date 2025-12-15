<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academia de San Martin</title>
    <link rel="icon" href="assets/images/logoadsm.jpg">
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
                
                <p class="max-w-3xl mx-auto text-base sm:text-lg md:text-xl text-blue-50/90 leading-relaxed typewriter">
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
                                <li class="flex gap-3 items-start">
                                    <svg class="w-8 h-8 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 14l9-5-9-5-9 5 9 5z"/>
                                        <path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                                    </svg>
                                    <div>
                                        <strong>Grade Tracking:</strong> View and manage quarterly, quarter, or yearly grades
                                    </div>
                                </li>
                                <li class="flex gap-3 items-start">
                                    <svg class="w-8 h-8 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                        <path fill-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" clip-rule="evenodd"/>
                                    </svg>
                                    <div>
                                        <strong>Attendance Monitoring:</strong> Record and review attendance data with summaries
                                    </div>
                                </li>
                                <li class="flex gap-3 items-start">
                                    <svg class="w-8 h-8 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                        <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2H4zm0 2h12v8H4V6z" clip-rule="evenodd"/>
                                    </svg>
                                    <div>
                                        <strong>Report Generation:</strong> Printable performance and attendance reports
                                    </div>
                                </li>
                                <li class="flex gap-3 items-start">
                                    <svg class="w-8 h-8 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    <div>
                                        <strong>Secure Login:</strong> Role-based access for Admin, Teacher, and Student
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
                                <li class="flex gap-3 items-start">
                                    <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                        <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                    </svg>
                                    <div>
                                        <strong>Address:</strong> Poblacion, Daanbantayan, Cebu
                                    </div>
                                </li>
                                <li class="flex gap-3 items-start">
                                    <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                                    </svg>
                                    <div>
                                        <strong>Phone:</strong> (032) 123-4567
                                    </div>
                                </li>
                                <li class="flex gap-3 items-start">
                                    <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                                    </svg>
                                    <div>
                                        <strong>Email:</strong> adsm@school.edu.ph
                                    </div>
                                </li>
                                <li class="flex gap-3 items-start">
                                    <svg class="w-6 h-6 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                        <path fill-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" clip-rule="evenodd"/>
                                    </svg>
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
                        <div class="text-2xl font-bold text-blue-600">500+</div>
                        <div class="text-sm text-gray-500">Students</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600">50+</div>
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
                <div class="space-y-6">
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-4 flex items-center">
                            <svg class="w-5 h-5 text-green-600 mr-2" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                            </svg>
                            Getting Started
                        </h3>
                        <p class="text-gray-600 mb-4">Use these default credentials to log in and explore the system:</p>
                        
                        <div class="grid gap-4">
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <div class="flex items-center mb-2">
                                    <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center mr-3">
                                        <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                        </svg>
                                    </div>
                                    <h4 class="font-semibold text-blue-900">Administrator</h4>
                                </div>
                                <div class="ml-11">
                                    <p class="text-sm text-blue-700"><strong>Email:</strong> admin@admin.com</p>
                                    <p class="text-sm text-blue-700"><strong>Password:</strong> admin123</p>
                                </div>
                            </div>
                            
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                <div class="flex items-center mb-2">
                                    <div class="w-8 h-8 bg-green-600 rounded-full flex items-center justify-center mr-3">
                                        <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                        </svg>
                                    </div>
                                    <h4 class="font-semibold text-green-900">Teacher</h4>
                                </div>
                                <div class="ml-11">
                                    <p class="text-sm text-green-700"><strong>Email:</strong> teacher@adsm.com</p>
                                    <p class="text-sm text-green-700"><strong>Password:</strong> teacher123</p>
                                </div>
                            </div>
                            
                            <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                                <div class="flex items-center mb-2">
                                    <div class="w-8 h-8 bg-purple-600 rounded-full flex items-center justify-center mr-3">
                                        <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                        </svg>
                                    </div>
                                    <h4 class="font-semibold text-purple-900">Student</h4>
                                </div>
                                <div class="ml-11">
                                    <p class="text-sm text-purple-700"><strong>Email:</strong> student@adsm.com</p>
                                    <p class="text-sm text-purple-700"><strong>Password:</strong> student123</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="border-t border-gray-200 pt-6">
                        <h3 class="font-semibold text-gray-900 mb-3 flex items-center">
                            <svg class="w-5 h-5 text-blue-600 mr-2" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                            </svg>
                            Need More Help?
                        </h3>
                        <p class="text-gray-600">Contact our support team for assistance with the system or any technical issues.</p>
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
                            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-white">Contact Us</h2>
                            <p class="text-orange-100 text-sm">Get in touch with our team</p>
                        </div>
                    </div>
                    <button onclick="closeModal('contactModal')" class="text-white/80 hover:text-white transition-colors p-2 hover:bg-white/10 rounded-full">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-8">
                <div class="grid md:grid-cols-2 gap-8">
                    <!-- Contact Info -->
                    <div class="space-y-6">
                        <div class="flex items-start space-x-4">
                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1">Address</h3>
                                <p class="text-gray-600">Academia de San Martin<br>Poblacion, Daanbantayan<br>Cebu, Philippines</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start space-x-4">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1">Email</h3>
                                <p class="text-gray-600">info@adsm.edu.ph<br>support@adsm.edu.ph</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start space-x-4">
                            <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-purple-600" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1">Phone</h3>
                                <p class="text-gray-600">(032) 123-4567<br>+63 917 123 4567</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start space-x-4">
                            <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5 text-orange-600" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8z"/>
                                    <path d="M12.5 7H11v6l5.25 3.15.75-1.23-4.5-2.67z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-1">Office Hours</h3>
                                <p class="text-gray-600">Monday - Friday<br>7:00 AM - 4:00 PM</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Contact Form -->
                    <div class="bg-gray-50 rounded-xl p-6">
                        <h3 class="font-semibold text-gray-900 mb-4">Send us a message</h3>
                        <form class="space-y-4">
                            <div>
                                <input type="text" placeholder="Your Name" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                            </div>
                            <div>
                                <input type="email" placeholder="Your Email" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                            </div>
                            <div>
                                <textarea placeholder="Your Message" rows="4" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-none"></textarea>
                            </div>
                            <button type="submit" class="w-full bg-gradient-to-r from-orange-600 to-red-600 text-white py-3 px-6 rounded-lg hover:from-orange-700 hover:to-red-700 transition-all transform hover:scale-105">
                                Send Message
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
</body>
</html>