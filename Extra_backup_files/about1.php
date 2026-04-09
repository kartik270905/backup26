<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About Us - Car Rental System</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link href="styles.css" rel="stylesheet">
  <style>
    .about-hero {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 80px 0;
      text-align: center;
    }
    .about-section {
      padding: 60px 0;
    }
    .feature-card {
      text-align: center;
      padding: 30px;
      border-radius: 10px;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      border: none;
    }
    .feature-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    .feature-icon {
      font-size: 3rem;
      margin-bottom: 20px;
      color: #667eea;
    }
    .stats-row {
      background: #f8f9fa;
      padding: 60px 0;
    }
    .stat-item {
      text-align: center;
      padding: 20px;
    }
    .stat-number {
      font-size: 3rem;
      font-weight: 700;
      color: #667eea;
      display: block;
    }
    .stat-label {
      font-size: 1.1rem;
      color: #6c757d;
      margin-top: 5px;
    }
    .team-member {
      text-align: center;
      margin-bottom: 30px;
    }
    .team-img {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      object-fit: cover;
      margin: 0 auto 20px;
      border: 4px solid #667eea;
    }
    .testimonial {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 30px;
      margin-bottom: 30px;
      position: relative;
    }
    .testimonial::before {
      content: '"';
      font-size: 6rem;
      color: #667eea;
      position: absolute;
      top: -10px;
      left: 20px;
      font-family: serif;
    }
    .testimonial-text {
      font-style: italic;
      margin-bottom: 20px;
      font-size: 1.1rem;
    }
    .testimonial-author {
      font-weight: 600;
      color: #667eea;
    }
    .cta-section {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      text-align: center;
      padding: 80px 0;
    }
    .btn-cta {
      background: white;
      color: #667eea;
      border: none;
      padding: 12px 30px;
      font-size: 1.1rem;
      font-weight: 600;
      border-radius: 25px;
      transition: all 0.3s ease;
      margin-top: 20px;
    }
    .btn-cta:hover {
      background: #f8f9fa;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.2);
      color: #667eea;
    }
    @media (max-width: 768px) {
      .about-hero {
        padding: 50px 0;
      }
      .about-section {
        padding: 40px 0;
      }
      .stat-number {
        font-size: 2rem;
      }
    }
  </style>
</head>
<body class="hold-transition layout-top-nav">
<div class="wrapper">
  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-light navbar-white">
    <div class="container">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" data-widget="pushmenu" href="#" role="button">
            <i class="fas fa-bars"></i>
          </a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
          <a href="dashboard.php" class="nav-link">Dashboard</a>
        </li>
      </ul>
      <div class="navbar-nav ml-auto">
        <a href="logout.php" class="nav-link">
          <i class="fas fa-sign-out-alt mr-2"></i>Logout
        </a>
      </div>
    </div>
  </nav>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Hero Section -->
    <section class="about-hero">
      <div class="container">
        <div class="row">
          <div class="col-lg-8 mx-auto">
            <h1 class="display-4 font-weight-bold mb-4">Welcome to Car Rental System</h1>
            <p class="lead mb-4">Your trusted partner for premium car rental services. We make every journey extraordinary.</p>
            <div class="row">
              <div class="col-md-4">
                <div class="d-flex align-items-center justify-content-center mb-3">
                  <i class="fas fa-car-side fa-2x text-white-50 mr-3"></i>
                  <span class="h5">500+ Vehicles</span>
                </div>
              </div>
              <div class="col-md-4">
                <div class="d-flex align-items-center justify-content-center mb-3">
                  <i class="fas fa-users fa-2x text-white-50 mr-3"></i>
                  <span class="h5">10K+ Customers</span>
                </div>
              </div>
              <div class="col-md-4">
                <div class="d-flex align-items-center justify-content-center mb-3">
                  <i class="fas fa-star fa-2x text-white-50 mr-3"></i>
                  <span class="h5">4.9 Rating</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Our Story -->
    <section class="about-section bg-light">
      <div class="container">
        <div class="row">
          <div class="col-lg-6">
            <h2 class="section-title mb-4">Our Story</h2>
            <p class="lead mb-4">Founded in 2015, Car Rental System started with just 5 vehicles and a simple mission: to provide reliable transportation solutions that fit every budget and lifestyle.</p>
            <p class="mb-4">Today, we proudly serve thousands of customers across multiple cities, offering a diverse fleet of vehicles from economy sedans to luxury SUVs. Our commitment to quality service, competitive pricing, and customer satisfaction has made us the preferred choice for car rentals.</p>
            <div class="row">
              <div class="col-md-6">
                <div class="text-center mb-4">
                  <i class="fas fa-calendar-alt fa-3x text-primary mb-3"></i>
                  <h5>9+ Years</h5>
                  <p class="text-muted">of Excellence</p>
                </div>
              </div>
              <div class="col-md-6">
                <div class="text-center mb-4">
                  <i class="fas fa-globe fa-3x text-success mb-3"></i>
                  <h5>5+ Cities</h5>
                  <p class="text-muted">of Operation</p>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="position-relative">
              <img src="https://images.unsplash.com/photo-1503376780353-7e6692767b70?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80" 
                   alt="Car Rental Fleet" class="img-fluid rounded shadow" style="height: 400px; object-fit: cover;">
              <div class="position-absolute top-0 right-0 bg-primary text-white p-2 rounded-bottom-left rounded-top-right">
                <small>Our Fleet in Action</small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Features -->
    <section class="about-section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-8 text-center">
            <h2 class="section-title mb-5">Why Choose Us?</h2>
            <p class="lead mb-5">We stand out with our commitment to excellence and customer satisfaction. Here's what makes us different:</p>
          </div>
        </div>
        <div class="row">
          <div class="col-lg-4 col-md-6 mb-4">
            <div class="card feature-card h-100">
              <div class="card-body">
                <div class="feature-icon">
                  <i class="fas fa-shipping-fast"></i>
                </div>
                <h5 class="card-title">24/7 Availability</h5>
                <p class="card-text">Book anytime, anywhere. Our system is available 24/7 with instant confirmation and real-time availability updates.</p>
              </div>
            </div>
          </div>
          <div class="col-lg-4 col-md-6 mb-4">
            <div class="card feature-card h-100">
              <div class="card-body">
                <div class="feature-icon">
                  <i class="fas fa-dollar-sign"></i>
                </div>
                <h5 class="card-title">Transparent Pricing</h5>
                <p class="card-text">No hidden fees, no surprises. Get exactly what you pay for with our clear, upfront pricing and flexible rental options.</p>
              </div>
            </div>
          </div>
          <div class="col-lg-4 col-md-6 mb-4">
            <div class="card feature-card h-100">
              <div class="card-body">
                <div class="feature-icon">
                  <i class="fas fa-shield-alt"></i>
                </div>
                <h5 class="card-title">Comprehensive Insurance</h5>
                <p class="card-text">Drive with peace of mind. All our vehicles come with comprehensive insurance coverage and 24/7 roadside assistance.</p>
              </div>
            </div>
          </div>
          <div class="col-lg-4 col-md-6 mb-4">
            <div class="card feature-card h-100">
              <div class="card-body">
                <div class="feature-icon">
                  <i class="fas fa-mobile-alt"></i>
                </div>
                <h5 class="card-title">Mobile App</h5>
                <p class="card-text">Manage your rentals on the go. Track your booking, extend rental periods, and access support through our mobile app.</p>
              </div>
            </div>
          </div>
          <div class="col-lg-4 col-md-6 mb-4">
            <div class="card feature-card h-100">
              <div class="card-body">
                <div class="feature-icon">
                  <i class="fas fa-headset"></i>
                </div>
                <h5 class="card-title">24/7 Support</h5>
                <p class="card-text">Our dedicated support team is available round the clock to assist you with any questions or concerns during your rental.</p>
              </div>
            </div>
          </div>
          <div class="col-lg-4 col-md-6 mb-4">
            <div class="card feature-card h-100">
              <div class="card-body">
                <div class="feature-icon">
                  <i class="fas fa-leaf"></i>
                </div>
                <h5 class="card-title">Eco-Friendly Fleet</h5>
                <p class="card-text">Choose from our selection of hybrid and electric vehicles. Rent green and contribute to a sustainable future.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Statistics -->
    <section class="stats-row">
      <div class="container">
        <div class="row">
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="stat-item">
              <span class="stat-number">500+</span>
              <div class="stat-label">Vehicles Available</div>
            </div>
          </div>
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="stat-item">
              <span class="stat-number">10K+</span>
              <div class="stat-label">Happy Customers</div>
            </div>
          </div>
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="stat-item">
              <span class="stat-number">50K+</span>
              <div class="stat-label">Successful Rentals</div>
            </div>
          </div>
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="stat-item">
              <span class="stat-number">99%</span>
              <div class="stat-label">Customer Satisfaction</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Our Team -->
    <section class="about-section bg-light">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-8 text-center">
            <h2 class="section-title mb-5">Meet Our Team</h2>
            <p class="lead mb-5">Behind every great service is a dedicated team of professionals who are passionate about what they do.</p>
          </div>
        </div>
        <div class="row">
          <div class="col-lg-3 col-md-6 team-member">
            <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=387&q=80" 
                 alt="John Smith - CEO" class="team-img">
            <h5 class="mb-1">John Smith</h5>
            <p class="text-muted mb-2">CEO & Founder</p>
            <p class="text-muted small">With over 15 years in the automotive industry, John leads our vision for innovative mobility solutions.</p>
          </div>
          <div class="col-lg-3 col-md-6 team-member">
            <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=387&q=80" 
                 alt="Sarah Johnson - Operations Manager" class="team-img">
            <h5 class="mb-1">Sarah Johnson</h5>
            <p class="text-muted mb-2">Operations Manager</p>
            <p class="text-muted small">Sarah ensures smooth operations and exceptional customer service across all our locations.</p>
          </div>
          <div class="col-lg-3 col-md-6 team-member">
            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1974&q=80" 
                 alt="Mike Chen - Technical Lead" class="team-img">
            <h5 class="mb-1">Mike Chen</h5>
            <p class="text-muted mb-2">Technical Lead</p>
            <p class="text-muted small">Mike develops cutting-edge technology that powers our seamless booking and management system.</p>
          </div>
          <div class="col-lg-3 col-md-6 team-member">
            <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1974&q=80" 
                 alt="Emma Davis - Customer Success" class="team-img">
            <h5 class="mb-1">Emma Davis</h5>
            <p class="text-muted mb-2">Customer Success Manager</p>
            <p class="text-muted small">Emma is dedicated to ensuring every customer has a positive and memorable rental experience.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Customer Testimonials -->
    <section class="about-section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-8 text-center">
            <h2 class="section-title mb-5">What Our Customers Say</h2>
            <p class="lead mb-5">Don't just take our word for it. Here's what our customers have to say about their experience with us.</p>
          </div>
        </div>
        <div class="row">
          <div class="col-lg-6">
            <div class="testimonial">
              <div class="testimonial-text">
                "The booking process was incredibly smooth and the car was exactly as described. The customer service team went above and beyond to make my trip memorable. Highly recommended!"
              </div>
              <div class="testimonial-author">
                - Sarah M., Business Traveler
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="testimonial">
              <div class="testimonial-text">
                "I was nervous about renting a car for the first time, but the entire process was so easy! The vehicle was clean and well-maintained. Will definitely use them again."
              </div>
              <div class="testimonial-author">
                - James R., First-time Renter
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="testimonial">
              <div class="testimonial-text">
                "Best rental experience I've ever had. The pricing was transparent, pickup and drop-off were seamless, and the car was perfect for our family road trip."
              </div>
              <div class="testimonial-author">
                - Lisa & Family
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="testimonial">
              <div class="testimonial-text">
                "As a frequent business traveler, I need reliability. This company delivers on every level - from the app to the vehicle quality to the support team. Five stars!"
              </div>
              <div class="testimonial-author">
                - Michael T., Corporate Client
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Call to Action -->
    <section class="cta-section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-8 text-center">
            <h2 class="display-4 font-weight-bold mb-4">Ready to Start Your Journey?</h2>
            <p class="lead mb-4">Join thousands of satisfied customers who trust us for their transportation needs.</p>
            <a href="dashboard.php" class="btn btn-cta btn-lg">Book Your Car Now</a>
          </div>
        </div>
      </div>
    </section>
  </div>

  <!-- Footer -->
  <footer class="main-footer">
    <div class="container">
      <div class="row">
        <div class="col-md-4">
          <h5>Car Rental System</h5>
          <p class="text-muted">Your trusted partner for premium car rental services since 2015.</p>
        </div>
        <div class="col-md-4">
          <h6>Quick Links</h6>
          <ul class="list-unstyled">
            <li><a href="dashboard.php" class="text-muted">Dashboard</a></li>
            <li><a href="about.php" class="text-muted">About Us</a></li>
            <li><a href="contact.php" class="text-muted">Contact</a></li>
          </ul>
        </div>
        <div class="col-md-4">
          <h6>Contact Info</h6>
          <p class="text-muted">
            <i class="fas fa-phone mr-2"></i>+1 (555) 123-4567<br>
            <i class="fas fa-envelope mr-2"></i>info@carrentalsystem.com<br>
            <i class="fas fa-map-marker-alt mr-2"></i>123 Main St, Business City
          </p>
        </div>
      </div>
      <hr>
      <div class="row">
        <div class="col-12 text-center">
          <p class="mb-0">&copy; 2024 Car Rental System. All rights reserved.</p>
        </div>
      </div>
    </div>
  </footer>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script>
// Smooth scrolling for anchor links
$(document).ready(function() {
  $("a[href^='#']").on('click', function(event) {
    var target = $(this.getAttribute('href'));
    if (target.length) {
      event.preventDefault();
      $('html, body').stop().animate({
        scrollTop: target.offset().top - 70
      }, 1000);
    }
  });

  // Add animation on scroll
  function animateOnScroll() {
    $('.feature-card').each(function() {
      var elementTop = $(this).offset().top;
      var elementBottom = elementTop + $(this).outerHeight();
      var viewportTop = $(window).scrollTop();
      var viewportBottom = viewportTop + $(window).height();
      
      if (elementBottom > viewportTop && elementTop < viewportBottom) {
        $(this).addClass('animated fadeInUp');
      }
    });
  }

  $(window).scroll(animateOnScroll);
  animateOnScroll();
});
</script>
</body>
</html>