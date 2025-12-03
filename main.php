<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockFlow Pro - Smart Inventory Management</title>
    <!-- Load Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Use Inter font family -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc; /* Light gray background */
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'primary': '#1d4ed8', // Royal Blue
                        'secondary': '#34d399', // Emerald Green
                        'dark-bg': '#0f172a', // Slate 900
                    },
                }
            }
        }
    </script>
</head>
<body class="text-slate-800">

    <!-- Navigation Header -->
    <header class="sticky top-0 z-10 bg-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex justify-between items-center">
            <!-- Logo -->
            <div class="flex items-center space-x-2">
                <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10l2 2 2-2V7m0 10V7m0 0l-2-2-2 2M8 7h8m0 10l2 2 2-2V7m0 0l-2-2-2 2m0 0V7"></path>
                </svg>
                <span class="text-2xl font-bold text-slate-900">StockFlow <span class="text-primary">Pro</span></span>
            </div>
            <!-- Login Button (Visible on Desktop) -->
            <a href="/login-page-placeholder" id="desktop-login-btn" class="hidden sm:inline-block px-5 py-2 text-sm font-semibold text-white bg-primary hover:bg-blue-700 transition duration-300 rounded-lg shadow-md hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-primary focus:ring-opacity-50">
                Go to Login
            </a>
        </div>
    </header>

    <main>
        <!-- 1. Hero Section -->
        <section class="bg-white pt-16 pb-24 sm:pt-24 sm:pb-32">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h1 class="text-5xl sm:text-6xl lg:text-7xl font-extrabold tracking-tight text-slate-900 leading-tight">
                    <span class="block">Master Your Inventory,</span>
                    <span class="block text-primary">Maximize Your Profit.</span>
                </h1>
                <p class="mt-6 text-xl text-slate-600 max-w-3xl mx-auto">
                    StockFlow Pro is the responsive, real-time inventory management solution built for the modern business. Stop counting, start controlling.
                </p>
                <div class="mt-10 flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-4">
                    <a href="/login-page-placeholder" class="inline-block w-full sm:w-auto px-10 py-4 text-lg font-bold text-white bg-secondary hover:bg-emerald-500 transition duration-300 rounded-xl shadow-lg transform hover:scale-[1.02] focus:outline-none focus:ring-4 focus:ring-secondary focus:ring-opacity-50">
                        Get Started - Access App
                    </a>
                    <a href="#features" class="inline-block w-full sm:w-auto px-10 py-4 text-lg font-semibold text-primary border border-primary hover:bg-primary hover:text-white transition duration-300 rounded-xl shadow-md transform hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-primary focus:ring-opacity-50">
                        See Key Features
                    </a>
                </div>
            </div>
        </section>

        <!-- 2. Feature Grid -->
        <section id="features" class="py-20 sm:py-24 bg-dark-bg text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center">
                    <h2 class="text-base font-semibold text-secondary tracking-wide uppercase">Core Capabilities</h2>
                    <p class="mt-2 text-3xl font-extrabold text-white sm:text-4xl">Built for Efficiency and Growth</p>
                </div>

                <div class="mt-16 grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-3">
                    
                    <!-- Feature 1: Real-Time Tracking -->
                    <div class="bg-slate-800 p-8 rounded-xl shadow-2xl transition duration-500 hover:bg-slate-700 hover:shadow-primary/50 transform hover:-translate-y-1">
                        <div class="flex items-center justify-center h-12 w-12 rounded-lg bg-primary/20 text-primary mb-4">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </div>
                        <h3 class="text-xl font-bold text-white">Real-Time Tracking</h3>
                        <p class="mt-3 text-slate-300">Monitor stock levels, movements, and valuations instantly. Make decisions based on the current truth, not outdated spreadsheets.</p>
                    </div>

                    <!-- Feature 2: Automated Alerts -->
                    <div class="bg-slate-800 p-8 rounded-xl shadow-2xl transition duration-500 hover:bg-slate-700 hover:shadow-primary/50 transform hover:-translate-y-1">
                        <div class="flex items-center justify-center h-12 w-12 rounded-lg bg-primary/20 text-primary mb-4">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                        </div>
                        <h3 class="text-xl font-bold text-white">Automated Low-Stock Alerts</h3>
                        <p class="mt-3 text-slate-300">Never run out of critical inventory. Set custom reorder points and receive proactive notifications to maintain optimal levels.</p>
                    </div>

                    <!-- Feature 3: Detailed Reporting -->
                    <div class="bg-slate-800 p-8 rounded-xl shadow-2xl transition duration-500 hover:bg-slate-700 hover:shadow-primary/50 transform hover:-translate-y-1">
                        <div class="flex items-center justify-center h-12 w-12 rounded-lg bg-primary/20 text-primary mb-4">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        </div>
                        <h3 class="text-xl font-bold text-white">Actionable Analytics</h3>
                        <p class="mt-3 text-slate-300">Generate visual reports on turnover rate, top-selling items, and stock aging to uncover actionable insights instantly.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Value Proposition Section -->
        <section class="py-20 sm:py-24">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="lg:grid lg:grid-cols-12 lg:gap-8 lg:items-center">
                    <div class="lg:col-span-6">
                        <h2 class="text-4xl font-extrabold text-slate-900 sm:text-5xl">
                            Scalability Built-In
                        </h2>
                        <p class="mt-4 text-lg text-slate-600">
                            Whether you manage a single warehouse or dozens of global locations, StockFlow Pro scales with your ambition. Our platform is fast, reliable, and engineered to handle millions of transactions without slowing down.
                        </p>
                        <div class="mt-8 space-y-4">
                            <div class="flex items-start">
                                <svg class="flex-shrink-0 h-6 w-6 text-secondary mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <p class="ml-3 text-base text-slate-700">Multi-location support with unified views.</p>
                            </div>
                            <div class="flex items-start">
                                <svg class="flex-shrink-0 h-6 w-6 text-secondary mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <p class="ml-3 text-base text-slate-700">Secure data architecture and automatic backups.</p>
                            </div>
                            <div class="flex items-start">
                                <svg class="flex-shrink-0 h-6 w-6 text-secondary mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <p class="ml-3 text-base text-slate-700">Designed for mobile and touch-based scanners.</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-12 lg:mt-0 lg:col-span-6 flex justify-center">
                        <!-- Placeholder Image (Data visualization mock) -->
                        <img src="https://placehold.co/600x400/1d4ed8/ffffff?text=Intuitive+Dashboard+Mockup" 
                             class="rounded-xl shadow-2xl ring-4 ring-primary/20 transform hover:scale-[1.01] transition duration-500" 
                             alt="StockFlow Pro Dashboard Preview"
                             onerror="this.onerror=null; this.src='https://placehold.co/600x400/1d4ed8/ffffff?text=Intuitive+Dashboard+Mockup';">
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. Final Call to Action -->
        <section class="bg-primary py-20 sm:py-24">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h2 class="text-4xl font-extrabold text-white sm:text-5xl">
                    Ready to Transform Your Operations?
                </h2>
                <p class="mt-4 text-xl text-blue-200 max-w-2xl mx-auto">
                    Log in now to access your personalized inventory dashboard and start saving time and money today.
                </p>
                <div class="mt-10">
                    <a href="/login-page-placeholder" class="inline-block px-12 py-5 text-xl font-bold text-primary bg-white hover:bg-slate-100 transition duration-300 rounded-xl shadow-2xl transform hover:scale-105 focus:outline-none focus:ring-4 focus:ring-white focus:ring-opacity-50">
                        Go to Login Page
                    </a>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-dark-bg/95 border-t border-slate-700">
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 text-center">
            <p class="text-sm text-slate-400">&copy; 2025 StockFlow Pro. All rights reserved.</p>
            <p class="mt-2 text-xs text-slate-500">Inventory Management Solutions. Built for speed and accuracy.</p>
        </div>
    </footer>

    <script>
        // Simple client-side interactivity: smooth scrolling for better UX.
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Interactivity for the main CTA link
        document.getElementById('desktop-login-btn').addEventListener('click', function(e) {
            console.log("Navigating to Login Page...");
            // In a real application, this would redirect the user.
            // e.preventDefault(); 
        });

        // Placeholder for real application navigation
        document.querySelectorAll('a[href="/login-page-placeholder"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                // Since this is a file preview environment, we just log a message 
                // instead of redirecting, but the link is set up.
                e.preventDefault(); 
                alert('Placeholder Action: Redirecting to your existing login page. (URL: /login-page-placeholder)');
                // window.location.href = '/your-actual-login-url';
            });
        });
    </script>

</body>
</html>