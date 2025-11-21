<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- Google verification --}}
    <meta name="google-site-verification" content="poaGOUqaY5FlQhXxaSF1HxUK_PzqfeO4rdvWhlKgyjA" /> 
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    
  <!-- Open Graph Meta Tags -->
  {{-- <meta property="og:title" content="Housing App - Find Your Dream Home">
  <meta property="og:description" content="Search thousands of amazing home options relevant to your needs.">
  <meta property="og:image" content="{{env('MAIN_URL')}}assets/hovee_app_logo.png">
  <meta property="og:url" content="{{env('MAIN_URL')}}">
  <meta property="og:type" content="website"> --}}

  <!-- Twitter Card (for Twitter/WhatsApp) -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Housing App - Find Your Dream Home">
  <meta name="twitter:description" content="Search thousands of amazing home options relevant to your needs.">
  <meta name="twitter:image" content="{{env('MAIN_URL')}}assets/hovee_app_logo.png">

{{-- <script>
  // Optional: Auto-redirect to Play Store / App Store
  window.location.href = "https://play.google.com/store/apps/details?id=com.example.housingapp";
</script> --}}


   <meta content="{{ $meta['description'] ?? 'Learn about hovee Rent, a trusted rental platform offering verified listings, transparent ratings, and tenant-owner support.' }}" name="description">
	<meta content="Hovee Rent" name="author">
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<meta name="keywords" content="{{ $meta['keywords'] ?? 'home rent in chennai, best rental platform, properties for rent, no brokerage fee, No : 1 rental platform, double verified listings,verified owners, verified tenants, user friendly platform, ratings based platform, properties in chennai, rental properties, property listings, owner-tenant ratings.' }}" />
     <script> localStorage.removeItem('#multi-location');</script>
    <link rel="icon" href="{{ asset('assets/images/hoveelogo.png') }}" type="image/x-icon" />
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
	<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon" />
	<link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" />
	<title>{{ $meta['title'] ?? 'hovee Rent' }}</title>
	<link rel="icon" href="{{ asset('assets/images/hoveelogo.png') }}" type="image/x-icon" />
	<link rel="stylesheet" href="{{ asset('assets/scss/main.scss') }}">
    <link href="{{ asset('assets/css/main.css') }}" rel="stylesheet" />

<style>
    .select2-container {
    width: auto !important;
    
}

.select2-search__field {
    width: auto !important;
}
.select2-dropdown--below {
    width: 315px !important;
}
.select2-selection__choice {
  max-width: 100%;
  white-space: normal !important;
  overflow: visible !important;
  text-overflow: initial !important;
  word-break: break-word;
}
.select2-selection__choice {
  position: relative;
}



.select2-selection__choice:hover::after {
  opacity: 1;
}

.property-rating-overlay {
    position: absolute !important;
    bottom: 10px !important;
    right: 10px !important;
    z-index: 2 !important;
}
.rating-badge {
    background-color: rgb(0 0 0 / .5) !important;
    padding: 5px 8px !important;
    display: flex !important;
    gap: 4px !important;
    align-items: center !important;
}
.desktoplogo img,
.desktoplogo-1 img {
    max-width: 180px !important;
}

@media (max-width: 992px) {
    .search-input {
        border-bottom: none;
        padding-bottom: 0px;
    }
    .search-input i {
    position: absolute;
    left: 20px;
    top: 52%;
    transform: translateY(-50%);
    color: #6c757d;
    font-size: 16px;
}
}

@media (max-width: 768px) {
    .select2-container--default .select2-selection--multiple .select2-selection__rendered {
    padding: 0 4px !important;
    display: contents !important;
}

}
</style>


<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-TTZ9NPNC');</script>
<!-- End Google Tag Manager -->

</head>
<body class="main-body">
    <!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TTZ9NPNC"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->

{{-- <script>
  window.onload = function() {
    if(!window.location.hash) {
        window.location = window.location + '#loaded';
        window.location.reload();
    } else {
        history.replaceState(null, null, ' ');
    }
}
</script> --}}


	<div id="global-loader">
		<img src="{{ asset('assets/images/loader.svg') }}" class="loader-img" alt="" loading="lazy">
	</div>
	<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
		<div class="modal-dialog">
			<div class="modal-content">
				<!-- <div class="modal-header">
					<h5 class="modal-title" id="logoutModalLabel">Confirm Sign out</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div> -->
				<div class="modal-body">
					Are you sure you want to logout?
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
					<button type="button" class="btn btn-primary" onclick="logout()">Yes</button>
				</div>
			</div>
		</div>
	</div>
	<div class="header-main">
		<div class="top-bar" style="background: #f7f7f7; border-bottom: none;">
			<div class="container">
				<div class="row justify-content-between">
					<div class="col-xl-6 col-lg-7 col-sm-4 col-6">
						<div class="top-bar-left d-flex">
							<div class="clearfix">
								<ul class="socials">
									<li>
										<a class="social-icon text-dark" target="blank" href="https://www.facebook.com/hoveeRent"><i class="fa fa-facebook"></i></a>
										
									</li>
									<li>
										<a class="social-icon text-dark" target="blank" href="https://www.instagram.com/hoveerent/"><i class="fa fa-instagram"></i></a>
										
									</li>
									<li>
										<a class="social-icon text-dark" target="blank" href="https://x.com/hoveeRent"><i class="fa fa-twitter"></i></a>
									</li>
		
									<li>
										<a class="social-icon text-dark" target="blank" href="https://www.youtube.com/@hoveeRent"><svg style="color: #000" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-youtube" viewBox="0 0 16 16">
											<path d="M8.051 1.999h.089c.822.003 4.987.033 6.11.335a2.01 2.01 0 0 1 1.415 1.42c.101.38.172.883.22 1.402l.01.104.022.26.008.104c.065.914.073 1.77.074 1.957v.075c-.001.194-.01 1.108-.082 2.06l-.008.105-.009.104c-.05.572-.124 1.14-.235 1.558a2.01 2.01 0 0 1-1.415 1.42c-1.16.312-5.569.334-6.18.335h-.142c-.309 0-1.587-.006-2.927-.052l-.17-.006-.087-.004-.171-.007-.171-.007c-1.11-.049-2.167-.128-2.654-.26a2.01 2.01 0 0 1-1.415-1.419c-.111-.417-.185-.986-.235-1.558L.09 9.82l-.008-.104A31 31 0 0 1 0 7.68v-.123c.002-.215.01-.958.064-1.778l.007-.103.003-.052.008-.104.022-.26.01-.104c.048-.519.119-1.023.22-1.402a2.01 2.01 0 0 1 1.415-1.42c.487-.13 1.544-.21 2.654-.26l.17-.007.172-.006.086-.003.171-.007A100 100 0 0 1 7.858 2zM6.4 5.209v4.818l4.157-2.408z"/>
										  </svg></a>
										
									</li>
									<li>
										<a class="social-icon text-dark" target="blank" href="https://www.linkedin.com/feed/update/urn:li:activity:7328711535021686784">
											<svg style="color: #000" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-linkedin" viewBox="0 0 16 16">
  											<path d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854zm4.943 12.248V6.169H2.542v7.225zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248S2.4 3.226 2.4 3.934c0 .694.521 1.248 1.327 1.248zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225z"/>
                                        </svg>
										</a>
										
									</li>
								</ul>
							</div>
							<div class="clearfix">
								<ul class="contact">
									<li class="me-5 d-lg-none">
										<a href="javascript:void(0);" class="callnumber text-dark"><span><i class="fa fa-phone me-1"></i>: +425 345 8765</span></a>
									</li>
								</ul>
							</div>
						</div>
					</div>
					<div class="col-xl-6 col-lg-5 col-sm-8 col-6">
						<div class="top-bar-right">
							<ul class="custom dashname">
								<li>
									<a style="color: #fff" href="{{ url('/how-works') }}" class="text-dark">
									<span style="color: #000">	<i class="fa fa-cogs" ></i> 
									<span class="mobile-none">How hovee Rent Works?</span>
								</span>
									</a>
								</li>
								@if(session('user'))
  <li class="nav-item dropdown hover-dropdown">
    <a class="nav-link dropdown-toggle text-dark p-0"  href="{{url('/subscription-plans')}}">
      <i class="fa fa-credit-card me-1"></i> <span class="mobile-none">Subscription Plans</span>
    </a>
  </li>
@else
  <li class="nav-item dropdown hover-dropdown">
    <a class="nav-link dropdown-toggle text-dark p-0" id="subscriptionDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
      <i class="fa fa-credit-card me-1"></i> <span class="mobile-none">Subscription Plans</span>
    </a>
    <ul class="dropdown-menu mt-1 subscription-dropdown" style="margin-top: 0px !important;" aria-labelledby="subscriptionDropdown">
      <li class="mb-2">
        <a class="dropdown-item subscription-item" href="{{url('/subscription-plans')}}">
          <img src="{{ asset('assets/images/hovee-rent-images/tenant.png') }}" alt="Tenant" class="me-1">
          Tenant
        </a>
      </li>
      <li>
        <a class="dropdown-item subscription-item" href="{{url('/subscription-plans')}}">
          <img src="{{ asset('assets/images/hovee-rent-images/owner.png') }}" alt="Owner" class="me-1">
          Owner
        </a>
      </li>
    </ul>
  </li>
@endif
								@if(session('user'))
								<li class="dropdown">
									<a href="{{ route('profile.index') }}" class="text-white">
									<i class="fa fa-user-circle-o" ></i> 
										<span id="userNameSpan" class="text-dark"> <span class="mobile-none">{{ session('user')->first_name }}</span></span>
									</a>
								</li>
								<li class="d-flex align-items-center ms-2">
									<a href="#" class="text-white px-2" data-bs-toggle="modal" data-bs-target="#logoutModal">
									<i class="fa fa-sign-out " ></i> <span class="text-dark">
									<span class="mobile-none">Logout</span>
									</span>
									</a>
									<a href="{{env('MAIN_URL')}}notifications" data-count="0" id="notification-counter" class="text-dark ps-3">
									<i class="fa fa-bell"></i>
									</a>
								</li>
								@elseif(session('userdata'))
								<li>
									<a href="#" class="text-dark">
										<span>Download App</span>
									</a>
								</li>
								<li>
									<a href="#" class="text-dark">
										<span>Sign Up</span>
									</a>
								</li>
								<li>
									<a href="#" class="text-dark">
										<span>Login</span>
									</a>
								</li>
								@else
								
								<li>
									<a href="{{ url('/login') }}" class="text-dark">
									<i class="fa fa-sign-in" ></i> <span>Login</span>
									</a>
								</li>
								@endif
							</ul>
						</div>
					</div>
				</div>
				
			</div>
		</div>


		<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<!-- <div class="modal-header">
						<h5 class="modal-title" id="logoutModalLabel">Confirm Sign out</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div> -->
					<div class="modal-body">
						Are you sure you want to logout?
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
						<button type="button" class="btn btn-primary" onclick="logout()">Yes</button>
					</div>
				</div>
			</div>
		</div>

		<div class="sticky">
			<div class="horizontal-header clearfix ">
				<div class="container">
					<a id="horizontal-navtoggle" class="animated-arrow"><span></span></a>
					<span class="smllogo">
						<a href="#">
							<img src="{{ asset('assets/images/hovee-logo/hovee-rent-logo.png') }}" class="mobile-light-logo" width="120" alt="" loading="lazy" />
							<img src="{{ asset('assets/images/hovee-logo/hovee-rent-logo.png') }}" class="mobile-dark-logo" width="120" alt="" loading="lazy" />

						</a>
					</span>
					<a href="tel:245-6325-3256" class="callusbtn"><i class="fa fa-phone call" aria-hidden="true"></i></a>
				</div>
			</div>
		</div>
			<div class="horizontal-main clearfix " style="border-bottom: none">
				<div class="horizontal-mainwrapper container clearfix">
					@if(auth()->guard('web')->user())
					@if(auth()->guard('web')->user()->role == '2')
					<div class="desktoplogo">
						<a href="{{ env('MAIN_URL') }}">
						<img src="{{ asset('assets/images/hovee-logo/hovee-rent-logo.png') }}" alt="" loading="lazy">
						</a>
					</div>
					<div class="desktoplogo-1">
						<a href="{{ env('MAIN_URL') }}">
							<img src="{{ asset('assets/images/hovee-logo/hovee-rent-logo.png') }}" alt="" loading="lazy">
						</a>
					</div>
					@else
					<div class="desktoplogo">
						<a href="{{ env('MAIN_URL').'owner/dashboard'}}">
							<img src="{{ asset('assets/images/hovee-logo/hovee-rent-logo.png') }}" alt="" loading="lazy">
						</a>
					</div>
					<div class="desktoplogo-1">
						<a href="{{ env('MAIN_URL').'owner/dashboard'}}">
							<img src="{{ asset('assets/images/hovee-logo/hovee-rent-logo.png') }}" alt="" loading="lazy">
						</a>
					</div>
					@endif
					@else
					<div class="desktoplogo">
						<a href="{{ env('MAIN_URL') }}">
							<img src="{{ asset('assets/images/hovee-logo/hovee-rent-logo.png') }}" alt="" loading="lazy">
						</a>
					</div>
					<div class="desktoplogo-1">
						<a href="{{ env('MAIN_URL') }}">
							<img src="{{ asset('assets/images/hovee-logo/hovee-rent-logo.png') }}" alt="" loading="lazy">
						</a>
					</div>
					@endif
					@if(auth()->guard('web')->check())
					@if(auth()->guard('web')->user()->role == '1')
					

<nav class="horizontalMenu clearfix d-md-flex" style="border-bottom: none;">
    <ul class="horizontalMenu-list">
         
        <li aria-haspopup="true">

            <a href="javascript:void(0)">
            <i class="fa fa-tachometer" ></i> My Account <span class="fa fa-caret-down "></span></a>

            <ul class="sub-menu">
                <li aria-haspopup="true"><a href="{{ url('/owner/dashboard') }}">Dashboard</a></li>
                <li aria-haspopup="true"><a href="{{ route('profile.index') }}">Profile</a></li>
                 <li aria-haspopup="true"><a href="{{ url('verification-list-owner') }}">Verification</a></li>
                  <li aria-haspopup="true"><a href="{{ route('owner.enrollments') }}">Enrollment</a></li>
                   <li aria-haspopup="true"><a href="{{ route('owner.ratings') }}">Ratings</a></li>
                <li aria-haspopup="true"><a href="{{ route('owner.payments') }}">Payment</a></li>

            </ul>
        </li>
        <li aria-haspopup="true"><a href="{{ route('owner.my-properties') }}">
        <i class="fa fa-building rent-icon"></i> My Properties</a>
    </li>
    
        <li aria-haspopup="true">
            <span><a class="btn btn-secondary  " href="{{ route('owner.post-property') }}">Post Property Ad</a></span>
        </li>

       <li aria-haspopup="true" class="ms-3">
    <a href="{{ url('/') }}#downloadapp" class="btn-warning download-tenant-owner" style="background: #ffffff;
    color: #000000 !important;">Download App <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-apple" viewBox="0 0 16 16">
  <path d="M11.182.008C11.148-.03 9.923.023 8.857 1.18c-1.066 1.156-.902 2.482-.878 2.516s1.52.087 2.475-1.258.762-2.391.728-2.43m3.314 11.733c-.048-.096-2.325-1.234-2.113-3.422s1.675-2.789 1.698-2.854-.597-.79-1.254-1.157a3.7 3.7 0 0 0-1.563-.434c-.108-.003-.483-.095-1.254.116-.508.139-1.653.589-1.968.607-.316.018-1.256-.522-2.267-.665-.647-.125-1.333.131-1.824.328-.49.196-1.422.754-2.074 2.237-.652 1.482-.311 3.83-.067 4.56s.625 1.924 1.273 2.796c.576.984 1.34 1.667 1.659 1.899s1.219.386 1.843.067c.502-.308 1.408-.485 1.766-.472.357.013 1.061.154 1.782.539.571.197 1.111.115 1.652-.105.541-.221 1.324-1.059 2.238-2.758q.52-1.185.473-1.282"/>
  <path d="M11.182.008C11.148-.03 9.923.023 8.857 1.18c-1.066 1.156-.902 2.482-.878 2.516s1.52.087 2.475-1.258.762-2.391.728-2.43m3.314 11.733c-.048-.096-2.325-1.234-2.113-3.422s1.675-2.789 1.698-2.854-.597-.79-1.254-1.157a3.7 3.7 0 0 0-1.563-.434c-.108-.003-.483-.095-1.254.116-.508.139-1.653.589-1.968.607-.316.018-1.256-.522-2.267-.665-.647-.125-1.333.131-1.824.328-.49.196-1.422.754-2.074 2.237-.652 1.482-.311 3.83-.067 4.56s.625 1.924 1.273 2.796c.576.984 1.34 1.667 1.659 1.899s1.219.386 1.843.067c.502-.308 1.408-.485 1.766-.472.357.013 1.061.154 1.782.539.571.197 1.111.115 1.652-.105.541-.221 1.324-1.059 2.238-2.758q.52-1.185.473-1.282"/>
</svg> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-google-play" viewBox="0 0 16 16">
  <path d="M14.222 9.374c1.037-.61 1.037-2.137 0-2.748L11.528 5.04 8.32 8l3.207 2.96zm-3.595 2.116L7.583 8.68 1.03 14.73c.201 1.029 1.36 1.61 2.303 1.055zM1 13.396V2.603L6.846 8zM1.03 1.27l6.553 6.05 3.044-2.81L3.333.215C2.39-.341 1.231.24 1.03 1.27"/>
</svg></a>
</li>
</nav>
					@else
					
<nav class="horizontalMenu clearfix d-md-flex" style="border-bottom: none;">
    <ul class="horizontalMenu-list">
        <li aria-haspopup="true"><a href="{{ url('/') }}">

                <i class="fa fa-home "></i> Home</a></li>

                <li aria-haspopup="true">
            <a href="{{ route('profile.index') }}">
            <i class="fa fa-tachometer" ></i> My Account <span class="fa fa-caret-down"></span></a>
            <ul class="sub-menu">
                 <li aria-haspopup="true"><a href="{{ url('/dashboard-tenant') }}">Dashboard</a></li>
                <li aria-haspopup="true"><a href="{{ route('profile.index') }}">Profile</a></li>
                <li aria-haspopup="true"><a href="{{ url('verification-list-tenant') }}">Verification</a></li>
                <li aria-haspopup="true"><a href="{{ url('tenant-enrolment') }}">Enrollment</a></li>
                <li aria-haspopup="true"><a href="{{ url('/tenant-myratings') }}">Ratings</a></li>
                <li aria-haspopup="true"><a href="{{ url('/payments-list') }}"> Payments</a></li>
            </ul>
        </li>
        <li aria-haspopup="true"><a href="javascript:void(0);">

                <i class="fa fa-building "></i> Properties <span class="fa fa-caret-down "></span></a>
            <ul class="sub-menu">
                <li aria-haspopup="true"><a href="{{ url('home-property') }}">Home</a> </li>
                <li aria-haspopup="true"><a href="{{ url('commercial-property') }}">Commercial</a></li>
                <li aria-haspopup="true"><a href="{{ url('/pg-property') }}">PG</a></li>
            </ul>
        </li>
        
        
       

       
     
        <li aria-haspopup="true">
            <a href="{{ route('profile.favourites') }}" id="favourite-counter" data-count="0">
            <i class="fa fa-heart" ></i>
            </a>
        </li>
        <li aria-haspopup="true" class="ms-3">
    <a href="{{ url('/') }}#downloadapp" class="btn-warning download-tenant-owner" style="background: #ffffff;
    color: #000000 !important;">Download App <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-apple" viewBox="0 0 16 16">
  <path d="M11.182.008C11.148-.03 9.923.023 8.857 1.18c-1.066 1.156-.902 2.482-.878 2.516s1.52.087 2.475-1.258.762-2.391.728-2.43m3.314 11.733c-.048-.096-2.325-1.234-2.113-3.422s1.675-2.789 1.698-2.854-.597-.79-1.254-1.157a3.7 3.7 0 0 0-1.563-.434c-.108-.003-.483-.095-1.254.116-.508.139-1.653.589-1.968.607-.316.018-1.256-.522-2.267-.665-.647-.125-1.333.131-1.824.328-.49.196-1.422.754-2.074 2.237-.652 1.482-.311 3.83-.067 4.56s.625 1.924 1.273 2.796c.576.984 1.34 1.667 1.659 1.899s1.219.386 1.843.067c.502-.308 1.408-.485 1.766-.472.357.013 1.061.154 1.782.539.571.197 1.111.115 1.652-.105.541-.221 1.324-1.059 2.238-2.758q.52-1.185.473-1.282"/>
  <path d="M11.182.008C11.148-.03 9.923.023 8.857 1.18c-1.066 1.156-.902 2.482-.878 2.516s1.52.087 2.475-1.258.762-2.391.728-2.43m3.314 11.733c-.048-.096-2.325-1.234-2.113-3.422s1.675-2.789 1.698-2.854-.597-.79-1.254-1.157a3.7 3.7 0 0 0-1.563-.434c-.108-.003-.483-.095-1.254.116-.508.139-1.653.589-1.968.607-.316.018-1.256-.522-2.267-.665-.647-.125-1.333.131-1.824.328-.49.196-1.422.754-2.074 2.237-.652 1.482-.311 3.83-.067 4.56s.625 1.924 1.273 2.796c.576.984 1.34 1.667 1.659 1.899s1.219.386 1.843.067c.502-.308 1.408-.485 1.766-.472.357.013 1.061.154 1.782.539.571.197 1.111.115 1.652-.105.541-.221 1.324-1.059 2.238-2.758q.52-1.185.473-1.282"/>
</svg> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-google-play" viewBox="0 0 16 16">
  <path d="M14.222 9.374c1.037-.61 1.037-2.137 0-2.748L11.528 5.04 8.32 8l3.207 2.96zm-3.595 2.116L7.583 8.68 1.03 14.73c.201 1.029 1.36 1.61 2.303 1.055zM1 13.396V2.603L6.846 8zM1.03 1.27l6.553 6.05 3.044-2.81L3.333.215C2.39-.341 1.231.24 1.03 1.27"/>
</svg></a>
</li>

    </ul>
</nav>






<script>
    $(document).ready(function() {
        var url = window.location.href;

        $('.horizontalMenu-list li a').each(function() {
            if (this.href === url) {
                $(this).addClass('active');
                $(this).find('.rent-icon').addClass('active');
            }
        });
    });
</script>
					@endif
					@else
					
@if(empty(session('userdata')))
<nav class="horizontalMenu clearfix d-md-flex" style="border-bottom: none" id="loaded">
    <ul class="horizontalMenu-list">
        <li aria-haspopup="true">
            <a href="{{ url('/') }}"><i class="fa fa-home" style="position: relative !important; right: 4px !important;"></i>Home</a>
        </li>
        <li aria-haspopup="true">
            <a href="{{ url('/about') }}"><i class="fa fa-info-circle" style="position: relative !important; right: 4px !important;"></i> About Us </a>
        </li>
        <li aria-haspopup="true">
            <a href="javascript:void(0);"><i class="fa fa-building"></i> Properties <span class="fa fa-caret-down m-0"></span></a>
            <ul class="sub-menu">
                <li aria-haspopup="true"><a href="{{ url('/home-property') }}">Home</a></li>
        <li aria-haspopup="true"><a href="{{ url('/commercial-property') }}">Commercial</a></li>
        <li aria-haspopup="true"><a href="{{ url('/pg-property') }}">PG</a></li>
    </ul>
    </li> 
        
        <li aria-haspopup="true" class="ms-3">
    <a href="{{ url('/') }}#downloadapp" class="btn-warning download-tenant-owner" style="background: #ffffff;
    color: #000000 !important;">Download App <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-apple" viewBox="0 0 16 16">
  <path d="M11.182.008C11.148-.03 9.923.023 8.857 1.18c-1.066 1.156-.902 2.482-.878 2.516s1.52.087 2.475-1.258.762-2.391.728-2.43m3.314 11.733c-.048-.096-2.325-1.234-2.113-3.422s1.675-2.789 1.698-2.854-.597-.79-1.254-1.157a3.7 3.7 0 0 0-1.563-.434c-.108-.003-.483-.095-1.254.116-.508.139-1.653.589-1.968.607-.316.018-1.256-.522-2.267-.665-.647-.125-1.333.131-1.824.328-.49.196-1.422.754-2.074 2.237-.652 1.482-.311 3.83-.067 4.56s.625 1.924 1.273 2.796c.576.984 1.34 1.667 1.659 1.899s1.219.386 1.843.067c.502-.308 1.408-.485 1.766-.472.357.013 1.061.154 1.782.539.571.197 1.111.115 1.652-.105.541-.221 1.324-1.059 2.238-2.758q.52-1.185.473-1.282"/>
  <path d="M11.182.008C11.148-.03 9.923.023 8.857 1.18c-1.066 1.156-.902 2.482-.878 2.516s1.52.087 2.475-1.258.762-2.391.728-2.43m3.314 11.733c-.048-.096-2.325-1.234-2.113-3.422s1.675-2.789 1.698-2.854-.597-.79-1.254-1.157a3.7 3.7 0 0 0-1.563-.434c-.108-.003-.483-.095-1.254.116-.508.139-1.653.589-1.968.607-.316.018-1.256-.522-2.267-.665-.647-.125-1.333.131-1.824.328-.49.196-1.422.754-2.074 2.237-.652 1.482-.311 3.83-.067 4.56s.625 1.924 1.273 2.796c.576.984 1.34 1.667 1.659 1.899s1.219.386 1.843.067c.502-.308 1.408-.485 1.766-.472.357.013 1.061.154 1.782.539.571.197 1.111.115 1.652-.105.541-.221 1.324-1.059 2.238-2.758q.52-1.185.473-1.282"/>
</svg> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-google-play" viewBox="0 0 16 16">
  <path d="M14.222 9.374c1.037-.61 1.037-2.137 0-2.748L11.528 5.04 8.32 8l3.207 2.96zm-3.595 2.116L7.583 8.68 1.03 14.73c.201 1.029 1.36 1.61 2.303 1.055zM1 13.396V2.603L6.846 8zM1.03 1.27l6.553 6.05 3.044-2.81L3.333.215C2.39-.341 1.231.24 1.03 1.27"/>
</svg></a>
</li>

<li aria-haspopup="true">
            <a href="{{ url('/enquiry') }}" class="enquiry-icon"><img src="{{ asset('assets/images/hovee-rent-images/question.png') }}" loading="lazy" alt="enquiry-icon" style="position: relative !important; right: -10px !important; bottom: 5px;"></a>
        </li>
    </ul>
</nav>
@else
<nav class="horizontalMenu clearfix d-md-flex">
    <ul class="horizontalMenu-list">
        <li aria-haspopup="true">
            <a href="#">Home</a>
        </li>
        <li aria-haspopup="true">
            <a href="#">About Us </a>
        </li>
        <li aria-haspopup="true">
            <a href="#">Properties <span class="fa fa-caret-down m-0"></span></a>
            <ul class="sub-menu">
                <li aria-haspopup="true"><a href="#">Home</a></li>
                <li aria-haspopup="true"><a href="#">Commercial</a></li>
                <li aria-haspopup="true"><a href="#">PG</a></li>
            </ul>
        </li>
        <li aria-haspopup="true">
            <a href="#">Subscription Plan</a>
        </li>
       
    </ul>
</nav>
@endif
					@endif
				</div>
			</div>

	</div>
	<script>
        function viewProfile() {
            var token = 'Bearer {{ session("token") }}';
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '{{ route('myprofile') }}');
            xhr.setRequestHeader('Authorization', token);
            xhr.onload = function() {
                if (xhr.status === 200) {
				var response = JSON.parse(xhr.responseText);
				if (response.redirect) {
					window.location.href = response.redirect;
				} else {
					$("#errorMessage").addClass("d-none");

				}
			} else {
				console.error('Error:', xhr.status, xhr.responseText);
			}

            };
            xhr.onerror = function() {
                console.error('Network error occurred');
            };
            xhr.send();
        }

        function logout()
		 {
        var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        var token = 'Bearer {{ session("token") }}';

        fetch('{{ route("logout") }}', {
            method: 'POST',
            headers: {
                'Authorization': token,
                'X-CSRF-TOKEN': csrfToken
            }
        })
        .then(response => {
            if (response.ok) {
                Toastify({
                    text: "Logout successful",
                    duration: 3000, 
                    close: true,
                    gravity: "top", 
                    position: "right",
                }).showToast();

                window.location.href = "{{ url('/') }}";
            } else {
                console.error('Error:', response.status);
            }
        })
        .catch(error => {
            console.error('Network error occurred:', error);
        });
    }
    </script>




@if (auth()->guard('web')->user())
    <a href="{{ env('MAIN_URL') }}property-list">
    @else
        <a href="{{ env('MAIN_URL') }}login">
@endif


<section >
    <div class="banner-1 cover-image sptb-2 sptb-tab bg-background2" data-bs-image-src="{{ asset($banners->first()->image) }}"
      style="background-attachment: fixed  !important; background-position: center; background-repeat: no-repeat; background-size: cover;"
        loading="lazy">
        <div class="header-text mb-0">
            <div class="container">
          <style></style>
                <div class="row">
                    <div class="col-xl-8 col-lg-12 col-md-12 d-block guest-search-bar mx-auto">
                        <div class="text-center text-white mb-1 ">
                           <h1 class="font-weight-bold dark-grey-text pb-2 fs-1 shining-text mb-0"
                             style="margin-bottom: 0.1rem !important">Every Journey Starts With the Right Place</h1>
                            <p class="mb-0">Start your next chapter in a space that feels just right - Explore Now</p>
                        </div>
                        <div class="button-list mb-2" style="display: flex; justify-content: center; margin: auto; gap: 10px; flex-wrap: wrap; width: 100%; align-items: center">
                            <a class="contactButton" href="{{ url('/home-property') }}"> 
                                Home
                                <div style="font-size: 15px; padding: 5px " class="iconButton">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><defs><style>.cls-1{fill:#ffffff}</style></defs><g id="Layer_2" data-name="Layer 2"><g id="_1" data-name="1"><path class="cls-1" d="M2 11h2v36H2zM22 11h2v36h-2zM44 13h2v34h-2z"/><path class="cls-1" d="M0 46h48v2H0z"/><path class="cls-1" transform="rotate(-45 7 7)" d="M-1.49 6h16.97v2H-1.49z"/><path class="cls-1" d="M47 14H25a1 1 0 0 1-.71-.29l-12-12a1 1 0 0 1-.21-1.09A1 1 0 0 1 13 0h22a1 1 0 0 1 .71.29l12 12a1 1 0 0 1 .21 1.09A1 1 0 0 1 47 14zm-21.59-2h19.18l-10-10H15.41z"/><path class="cls-1" transform="rotate(-45 33.998 6.997)" d="M33-1.49h2v16.97h-2z"/><path class="cls-1" transform="rotate(-45 26.998 6.997)" d="M26-1.49h2v16.97h-2z"/><path class="cls-1" d="M17 48H9a1 1 0 0 1-1-1V33a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1zm-7-2h6V34h-6zM17 28H9a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1zm-7-2h6v-6h-6z"/><path class="cls-1" d="M7 32h12v2H7zM7 26h12v2H7zM39 28H29a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1zm-9-2h8v-6h-8z"/><path class="cls-1" d="M27 26h14v2H27z"/><path class="cls-1" d="M33 19h2v8h-2zM33 33h2v8h-2z"/><path class="cls-1" d="M39 42H29a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1zm-9-2h8v-6h-8z"/><path class="cls-1" d="M27 40h14v2H27zM13 40h2v2h-2z"/></g></g></svg>
                                </div>
                            </a>
                            <a class="contactButton" href="{{ url('commercial-property') }}">
                                Commercial
                                <div style="font-size: 15px; padding: 5px " class="iconButton">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><path d="m28.558 7.098-.47 2.74a1 1 0 0 0 1.45 1.053L32 9.6l2.461 1.293a1 1 0 0 0 1.452-1.054l-.47-2.74 1.99-1.942a1 1 0 0 0-.553-1.705l-2.752-.4L32.897.558a1.04 1.04 0 0 0-1.793 0L29.873 3.05l-2.752.4a1 1 0 0 0-.554 1.705zM42.558 12.098l-.47 2.74a1 1 0 0 0 1.45 1.053L46 14.6l2.461 1.293a1 1 0 0 0 1.452-1.054l-.47-2.74 1.99-1.942a1 1 0 0 0-.553-1.705l-2.752-.4-1.231-2.493a1.04 1.04 0 0 0-1.793 0L43.873 8.05l-2.752.4a1 1 0 0 0-.554 1.705zM54.558 19.098l-.47 2.74a1 1 0 0 0 1.45 1.053L58 21.6l2.461 1.293a1 1 0 0 0 1.452-1.054l-.47-2.74 1.99-1.941a1 1 0 0 0-.553-1.706l-2.752-.4-1.231-2.493a1.04 1.04 0 0 0-1.793 0l-1.231 2.493-2.752.4a1 1 0 0 0-.554 1.706zM14.558 12.098l-.47 2.74a1 1 0 0 0 1.45 1.053L18 14.6l2.461 1.293a1 1 0 0 0 1.452-1.054l-.47-2.74 1.99-1.942a1 1 0 0 0-.553-1.705l-2.752-.4-1.232-2.493a1.04 1.04 0 0 0-1.793 0l-1.23 2.493-2.752.4a1 1 0 0 0-.554 1.705zM2.558 19.098l-.47 2.74a1 1 0 0 0 1.45 1.053L6 21.6l2.461 1.293a1 1 0 0 0 1.452-1.054l-.47-2.74 1.99-1.941a1 1 0 0 0-.553-1.706l-2.752-.4-1.232-2.493a1.04 1.04 0 0 0-1.793 0l-1.23 2.493-2.752.4a1 1 0 0 0-.554 1.705zM63 62V29a1 1 0 0 0 0-2H46v35h-2V19a1 1 0 0 0-1-1H21a1 1 0 0 0-1 1v43h-2V27H1a1 1 0 0 0 0 2v33a1 1 0 0 0 0 2h62a1 1 0 0 0 0-2zm-8-29a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm-7-21a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zM10 33a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zM3 33a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zm33-33a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm-7-21a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm-7-21a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm0 7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm14 20v-7h-3v7h-2v-7h-3v7h-2V50a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v12z" style="fill:#ffffff"/><path style="fill:#ffffff" d="M24 36h2v2h-2zM31 29h2v2h-2zM28 51h8v2h-8zM31 36h2v2h-2zM24 22h2v2h-2zM31 43h2v2h-2zM31 22h2v2h-2zM38 29h2v2h-2zM24 43h2v2h-2zM24 29h2v2h-2zM38 22h2v2h-2zM38 43h2v2h-2zM38 36h2v2h-2zM57 48h2v2h-2zM50 48h2v2h-2zM57 55h2v2h-2zM50 55h2v2h-2zM57 34h2v2h-2zM50 34h2v2h-2zM57 41h2v2h-2zM50 41h2v2h-2zM5 48h2v2H5zM12 48h2v2h-2zM5 55h2v2H5zM12 55h2v2h-2zM5 34h2v2H5zM12 34h2v2h-2zM5 41h2v2H5zM12 41h2v2h-2z"/></svg>
                                </div>
                            </a>
                            <a class="contactButton" href="{{ url('pg-property') }}">
                                PG
                                <div style="font-size: 15px; padding: 5px " class="iconButton">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="#ffffff" d="M22 1H10a1 1 0 0 0-1 1v5H2a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h20a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1zM3 9h6v12H3zm18 12H11V3h10zM19 7h-6V5h6zm0 4h-6V9h6zm0 4h-6v-2h6zm0 4h-6v-2h6zM5 10h2v2H5zm0 4h2v2H5zm0 4h2v2H5z"/></svg>
                                </div>
                            </a>
                        </div>
                        <style>

.select2-selection__choice {
  background-color: #ffa012 !important; 
  color: #fff !important;
  border: none !important;
  border-radius: 25px !important;
  padding: 6px 12px !important;
  margin-top: 5px !important;
  margin-right: 5px !important;
  display: inline-block !important;
  white-space: nowrap !important;
  overflow: hidden !important;
  text-overflow: ellipsis !important;
  max-width: 150px !important; /* adjust width to control pill size */
  font-size: 14px !important;
}
.select2-selection__choice[title]:hover::after {
  content: attr(title) !important;
  position: absolute !important;
  background: rgba(0, 0, 0, 0.75) !important;
  color: #fff !important;
  padding: 5px 10px !important;
  font-size: 12px !important;
  border-radius: 5px !important;
  top: 100% !important;
  left: 0 !important;
  z-index: 9999 !important;
  white-space: nowrap !important;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #ffffff !important;
    margin-right: 4px !important;
}
.item-card2-list {
   
    padding-left: 0 !important;
    list-style: none !important;
    margin-bottom: 0 !important;
}

.item-card2-list li {
    display: flex !important;
    align-items: center !important;
    margin-bottom: 5px !important;
    min-width: 160px !important; /* Ensure li items align nicely */
}
.select2-container .select2-search--inline .select2-search__field {
    margin-top: 0px !important;
}
.select2-search__field {
    width: 200px !important;
}

</style>
          <div class="property-search-container">
    <form id="propertySearchForm" method="GET" action="{{ url('property-list') }}" class="property-search-form">
        <div class="search-input-group">
            <div class="search-input with-icon">
                <i class="fas fa-map-marker-alt"></i>
                <select id="multi-location" name="query[]" class="search-select" 
                        data-placeholder="Search by City or Location" multiple="multiple">
                </select>
            </div>
            
            <div class="search-input with-no-right-border">
                <select class="search-select" name="category" id="categorySelect">
                    <option value="Home" {{ isset($populate['category']) && $populate['category'] == 'Home' ? 'selected' : '' }}>Home</option>
                    <option value="Commercial" {{ isset($populate['category']) && $populate['category'] == 'Commercial' ? 'selected' : '' }}>Commercial</option>
                    <option value="PG" {{ isset($populate['category']) && $populate['category'] == 'PG' ? 'selected' : '' }}>PG</option>
                </select>
            </div>
            
            <button type="submit" class="search-button">
                <i class="fas fa-search"></i>
            </button>
        </div>
    </form>
</div>

<style>
    .property-search-container {
        width: 100%;
        max-width: 1000px; /* Adjust as needed */
        margin: 0 auto;
    }
    
    .property-search-form {
        width: 100%;
    }
    
    .search-input-group {
        display: flex;
        width: 100%;
        gap: 10px;
    }
    
    .search-input {
        flex: 1;
        min-width: 0; /* Prevents flex items from growing too large */
    }
    
    .search-input.with-icon {
        flex: 2; /* Gives more space to the location field */
        position: relative;
    }
    
  
</style>

<script>
    document.getElementById('propertySearchForm').addEventListener('submit', function (e) {
        const category = document.getElementById('categorySelect').value;
        let actionUrl = '';

        switch (category) {
            case 'Home':
                actionUrl = '{{ env("MAIN_URL") }}home-property';
                break;
            case 'Commercial':
                actionUrl = '{{ env("MAIN_URL") }}commercial-property';
                break;
            case 'PG':
                actionUrl = '{{ env("MAIN_URL") }}pg-property';
                break;
            default:
                actionUrl = '{{ env("MAIN_URL") }}property-list'; 
        }

        this.action = actionUrl;
    });
</script>
                        
                       
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
<script>
       @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: '',
            text: '{{ session('success') }}',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK'
        });
    @endif

    @if(session('warning'))
        Swal.fire({
            icon: 'warning',
            title: '',
            text: '{{ session('warning') }}',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK',
            showCancelButton: true, 
            cancelButtonText: 'Upgrade Plan', 
            cancelButtonColor: '#d33',
        }).then((result) => {
            if (result.isDismissed && result.dismiss === Swal.DismissReason.cancel) {
                window.location.href = "http://hoveerent.com/public/subscription-plans"; 
            }
        });
    @endif

    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: '',
            text: '{{ session('error') }}',
            confirmButtonColor: '#d33',
            confirmButtonText: 'OK'
        });
    @endif
</script>

<script>
    $('#search-property').click((e) => {
        e.preventDefault(); 
        $('#search-container').trigger('submit'); 
    });
    $('#search-wrapper').click((e) => {
        e.preventDefault(); 
    });
</script>



<section class="sptb bg-white" >
    <div class="container">
    <div class="section-title center-block text-center orange-bordered-box">
    <h2 style=" padding: 0.5rem; display: inline-block;">
        Recent Properties
    </h2>
</div>


        <div id="defaultCarousel" class="owl-carousel Card-owlcarousel owl-carousel-icons">
            
            @foreach ($properties as $property)
                <div class="item" onclick="storePropertyId({{ $property->id }})">
                    <div class="card mb-0 recent-card">
                        <div class="item-card2-img recent-card-img">
                            <div class="arrow-ribbon bg-primary">          @if ($property->category == 'PG')
                                                            @php
                                                                $pgRentArray = explode('-', $property->pg_rent);
                                                                $pgRent = $pgRentArray[0] ?? '';
                                                            @endphp
                                                            ₹{{ $pgRent }}/Month
                                                        @else
                                                            ₹{{ $property->expected_rent }}/Month
                                                        @endif</div>
                            @if (session()->has('user'))
                                <a href="{{ url('/property-detail/' . $property->id) }}"></a>
                            @else
                                <a href="{{ url('/login') }}"></a>
                            @endif
                            <div class="carousel-inner">
                                @if ($property->media->isEmpty())
                                    <p>
                                        <img src="{{ asset('assets/images/notfoundpro.png') }}" alt="No image found"
                                            class="cover-image square"
                                            style="width:150px;height:150px;margin-left:40px;top:30px;" loading="lazy">
                                        <br>
                                        <span style="margin-left:50px;">No image available</span>
                                    </p>
                                @else
                                    @foreach ($property->media as $media)
                                        <div class="carousel-item @if ($loop->first) active @endif">
                                            <img src="{{ asset($media->file_path) }}" class="cover-image square"
                                                alt="img" style="height:200px;" loading="lazy">
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            
                            <div class="property-rating-overlay">
                                @php
                                    $rating = $property->overall_rating;
                                    $full_stars = floor($rating);
                                    $half_star = $rating - $full_stars;
                                @endphp
                                
                                <div class="rating-badge">
                                    @for ($i = 1; $i <= 5; $i++)
                                        @if ($i <= $full_stars)
                                            <i class="fa fa-star text-warning"></i>
                                        @elseif($half_star > 0)
                                            <i class="fa fa-star-half-alt text-warning"></i>
                                            @php $half_star = 0; @endphp
                                        @else
                                            <i class="far fa-star text-warning"></i>
                                        @endif
                                    @endfor
                                    
                                   
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <div class="item-card2">
                                <div class="item-card2-text">
                                    <a href="{{ url('/property-detail/' . $property->id) }}" class="text-dark ">
                                        <span style="display: flex; gap: 10px;" class="mb-2"><h4 class="font-weight-bold">{{ $property->property_name }}</h4> <p class="mb-0">({{$property->category}})</p></span>
                                    </a>
                                    <p class="mb-5"><i class="fa fa-map-marker text-danger me-1"></i>
                                        @if ($property->location->isNotEmpty())
                                            @foreach ($property->location as $location)
                                                {{ $location->area }},
                                                {{ $location->city }}.
                                            @endforeach
                                        @else
                                            No address available
                                        @endif
                                    </p>
                                    <ul class="item-card2-list">
    @if ($property->category != 'PG')
        <li><a href="javascript:void(0);"><i class="fa fa-arrows-alt text-muted me-1"></i>
            {{ $property->size }}</a>
        </li>

        @if ($property->category == 'Home')
            <li>
                <a href="javascript:void(0);" class="icons">
                    <i class="fa fa-bed text-muted me-1"></i>{{ $property->bedrooms }} BHK
                </a>
            </li>
        @endif

        <li>
            <a href="javascript:void(0);" class="icons">
                <i class="fa fa-birthday-cake text-muted me-1"></i>
                @php
                    $ageContent = '';
                    switch ($property->age) {
                        case 1:
                            $ageContent = 'Less than a year';
                            break;
                        case 2:
                            $ageContent = '1 to 3 year';
                            break;
                        case 3:
                            $ageContent = '3 to 5 year';
                            break;
                        case 11:
                            $ageContent = '5 to 10 year';
                            break;
                        default:
                            $ageContent = 'More than 10 year';
                            break;
                    }
                @endphp
                {{ $ageContent }}
            </a>
        </li>

        <li>
            <a href="javascript:void(0);" class="icons">
                <i class="fa fa-compass text-muted me-1"></i>
                {{ $property->facing }} facing
            </a>
        </li>
    @else
        <li>
            <a href="javascript:void(0);" class="icons">
                <i class="fa fa-venus-mars text-muted me-1"></i>
                {{ $property->preferred_gender }}
            </a>
        </li>

        <li>
            <a href="javascript:void(0);" class="icons">
                <i class="fa fa-birthday-cake text-muted me-1"></i>
                @php
                    $ageContent = '';
                    switch ($property->age) {
                        case 1:
                            $ageContent = 'Less than a year';
                            break;
                        case 2:
                            $ageContent = '1 to 3 year';
                            break;
                        case 3:
                            $ageContent = '3 to 5 year';
                            break;
                        case 11:
                            $ageContent = '5 to 10 year';
                            break;
                        default:
                            $ageContent = 'More than 10 year';
                            break;
                    }
                @endphp
                {{ $ageContent }}
            </a>
        </li>

        <li>
            <a href="javascript:void(0);" class="icons text-nowrap">
                <i class="fas fa-bed text-muted me-1"></i>
                {{ implode(', ', explode(',', $property->room_category)) }}
            </a>
        </li>

        <li></li>
    @endif
</ul>

                                </div>
                            </div>
                        </div>


                    </div>
                </div>
            @endforeach
             
        </div>
        <p id="downloadapp"></p>
     
        
        
    </div>
</section>



<section class="sptb download" style="
    padding-top: 1rem !important;
    padding-bottom: 1rem !important;
">
    <div class="cover-image  bg-background-color bg-background5">
        <div class="content-text mb-0 text-white info">
            <div class="container">
                <div class="row">
                    <div data-aos="fade-right" class="col-xl-6 col-lg-6 col-md-12 col-sm-12 mt-3 aos-init aos-animate">
                        <div class=" text-white card-day mx-auto">
                            <h1 class="font-weight-bold dark-grey-text mb-5 fs-1 rental-maintext">
                                hovee Rent on the fly !</h1>

                            <h3 class="rental-subtext"> <i class="fa fa-quote-left pe-3"></i>

                                Download the hovee Rent app and find your perfect home! Trusted, easy, and free to use.
                            </h3>
                   
                            <h5 class="pt-2 mb-0">
                                Available on the App Store and Google Play.
                            </h5>

                           
                            

                           
                            <div class="d-flex gap-4">
                                <div class="mb-3 mt-5">
                                 <img src="{{ asset('assets/images/barcode.png') }}" width="100" alt="" loading="lazy">
                            </div>
                             <div class="btn-list pt-5 mt-0">
                                 <div class="mt-5">
                                <button class="btn rounded-pill btn-primary text-white" id="togglePropertiesBtn" style="background: #ffa012; border: #ffa012;">Download Now</button>

                               
                            </div>

                            </div>
                            
                              
                               
                            </div>
                             <div>
                                 <img src="{{ asset('assets/images/downloadapp.png') }}" alt="googleplay" width="25" class="playstore" loading="lazy">
                                <img src=" {{ asset('assets/images/goo.png') }}" alt="googleplay" width="25" class="playstore" loading="lazy">

                               </div>
                        </div>
                    </div>
               
                     <div data-aos="fade-left" class="col-xl-6 col-lg-6 col-md-12 col-sm-12 mx-auto mt-5">
                        <div class="row justify-content-center">
                                    <div class="col-4">
                                        <div class="team-img-2"> 
                                            <img src="{{ asset('assets/images/mob-images/hovee-rent-home.webp') }}" class="img-thumbnail-2 bg-transparent" alt="" width="180" loading="lazy">
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="team-img-2">
                                            <img src="{{ asset('assets/images/mob-images/hovee-rent-property.webp') }}" class="img-thumbnail-2 bg-transparent" alt="" width="180" loading="lazy">
                                        </div>
                                    </div>
                                    
                        </div>
                    </div>     
                </div>
            </div>
        </div>
    </div>
</section>


@if ($ratedProperties->isNotEmpty())
<section class="sptb bg-white">
    <div class="container">
        <div class="col-md-12">
            <div class="items-gallery">
                <div class="items-blog-tab text-center">
                    <div class="section-title center-block text-center orange-bordered-box">
                        <h2 style=" padding: 0.5rem; display: inline-block;">
                            Top Rated Properties
                        </h2>
                    </div>
                <div class="tab-content p-0">
                    <div class="tab-pane active" id="tab-1">
                     <div class="row pt-1 gy-2" id="propertyContainer">
    @foreach ($ratedProperties as $index => $property)
        <div class="col-xl-4 col-lg-4 col-md-6 mb-4">
            <div class="card recent-card" onclick="storePropertyId({{ $property->id }})">
                <span class="ribbon-2">
                    <span><i class="fa fa-home"></i></span>
                </span>
                
                <div class="item-card8-img" style="position: relative;">
                    <div class="arrow-ribbon bg-primary">          @if ($property->category == 'PG')
                                                            @php
                                                                $pgRentArray = explode('-', $property->pg_rent);
                                                                $pgRent = $pgRentArray[0] ?? '';
                                                            @endphp
                                                            ₹{{ $pgRent }}/Month
                                                        @else
                                                            ₹{{ $property->expected_rent }}/Month
                                                        @endif</div>
                    @if (session()->has('user'))
                        <a href="{{ url('/property-detail/' . $property->id) }}"></a>
                    @else
                        <a href="{{ url('/login') }}"></a>
                    @endif

                    @foreach ($property->media as $media)
                        <div class="carousel-item @if ($loop->first) active @endif">
                            <img src="{{ asset($media->file_path) }}" class="cover-image square" style="height:200px;width:100%;object-fit:cover" loading="lazy">
                        </div>
                    @endforeach
                                        
                    <div class="property-rating-overlay">
                        @php
                            $rating = $property->overall_rating;
                            $full_stars = floor($rating);
                            $half_star = $rating - $full_stars;
                        @endphp
                        
                        <div class="rating-badge">
                            @for ($i = 1; $i <= 5; $i++)
                                @if ($i <= $full_stars)
                                    <i class="fa fa-star text-warning"></i>
                                @elseif($half_star > 0)
                                    <i class="fa fa-star-half-alt text-warning"></i>
                                    @php $half_star = 0; @endphp
                                @else
                                    <i class="far fa-star text-warning"></i>
                                @endif
                            @endfor
                        </div>
                    </div>
                </div>
              
                <div class="card-body">
                    <div class="item-card2">
                        <div class="item-card2-text">
                            <a href="{{ url('/property-detail/' . $property->id) }}" class="text-dark">
                                <span style="display: flex; gap: 10px;" class="mb-2">
                                    <h4 class="font-weight-bold mb-0">{{ $property->property_name }}</h4>
                                    <p class="mb-0">( {{$property->category}} )</p>
                                </span>
                            </a>
                            <p class="mb-4 mt-1"><i class="fa fa-map-marker text-danger me-1"></i>
                                @if ($property->location->isNotEmpty())
                                    @foreach ($property->location as $location)
                                        {{ $location->area }},
                                        {{ $location->city }}.
                                    @endforeach
                                @else
                                    No address available
                                @endif
                            </p>
                            <ul class="item-card2-list">
                                @if ($property->category != 'PG')
                                    <li><a href="javascript:void(0);"><i class="fa fa-arrows-alt text-muted me-1"></i>
                                            {{ $property->size }}</a></li>
                                  @if ($property->category == 'Home')
        <li>
            <a href="javascript:void(0);" class="icons">
                <i class="fa fa-bed text-muted me-1"></i>{{ $property->bedrooms }} BHK
            </a>
        </li>
    @endif
                                        <a href="javascript:void(0);" class="icons"> <i
                                                class="fa fa-birthday-cake text-muted me-1"></i> 
                                            @php
                                                $ageContent = '';
                                                switch ($property->age) {
                                                    case 1:
                                                        $ageContent = 'Less than a year';
                                                        break;
                                                    case 2:
                                                        $ageContent = '1 to 3 year';
                                                        break;
                                                    case 3:
                                                        $ageContent = '3 to 5 year';
                                                        break;
                                                    case 11:
                                                        $ageContent = '5 to 10 year';
                                                        break;
                                                    default:
                                                        $ageContent = 'More than 10 year';
                                                        break;
                                                }
                                            @endphp
                                            {{ $ageContent }}
                                        </a>
                                    </li>
                                    <li><a href="javascript:void(0);" class="icons"> <i class="fa fa-compass text-muted me-1"></i>
                                            {{ $property->facing }} facing</a></li>
                                @else
                                    <li><a href="javascript:void(0);" class="icons"> <i class="fa fa-venus-mars text-muted me-1"></i>
                                            {{ $property->preferred_gender }}</a></li>
                                    <li>
                                        <a href="javascript:void(0);" class="icons"> <i
                                                class="fa fa-birthday-cake text-muted me-1"></i> 
                                            @php
                                                $ageContent = '';
                                                switch ($property->age) {
                                                    case 1:
                                                        $ageContent = 'Less than a year';
                                                        break;
                                                    case 2:
                                                        $ageContent = '1 to 3 year';
                                                        break;
                                                    case 3:
                                                        $ageContent = '3 to 5 year';
                                                        break;
                                                    case 11:
                                                        $ageContent = '5 to 10 year';
                                                        break;
                                                    default:
                                                        $ageContent = 'More than 10 year';
                                                        break;
                                                }
                                            @endphp
                                            {{ $ageContent }}
                                        </a>
                                    </li>
                                    <li>
                                        <a href="javascript:void(0);" class="icons text-nowrap"> <i class="fas fa-bed text-muted me-1"></i>
                                        {{ implode(', ', explode(',', $property->room_category)) }}</a>
                                    </li>
                                    <li></li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
         @if ($index == 5)
                                            @break
                                        @endif
    @endforeach
</div>
                                       
                                </div>


                                    <div class="row mt-5 hidden-properties gy-3" style="display: none;">
                                        @foreach ($ratedProperties as $index => $property)
                                            @if ($index > 5)
                                                  <div class="col-xl-4 col-lg-4 col-md-6 mb-4">
            <div class="card recent-card" onclick="storePropertyId({{ $property->id }})">
                <span class="ribbon-2">
                    <span><i class="fa fa-home"></i></span>
                </span>
                
                <div class="item-card8-img" style="position: relative;">
                    <div class="arrow-ribbon bg-primary">          @if ($property->category == 'PG')
                                                            @php
                                                                $pgRentArray = explode('-', $property->pg_rent);
                                                                $pgRent = $pgRentArray[0] ?? '';
                                                            @endphp
                                                            ₹{{ $pgRent }}/Month
                                                        @else
                                                            ₹{{ $property->expected_rent }}/Month
                                                        @endif</div>
                    @if (session()->has('user'))
                        <a href="{{ url('/property-detail/' . $property->id) }}"></a>
                    @else
                        <a href="{{ url('/login') }}"></a>
                    @endif

                    @foreach ($property->media as $media)
                        <div class="carousel-item @if ($loop->first) active @endif">
                            <img src="{{ asset($media->file_path) }}" class="cover-image square" style="height:200px;width:100%;object-fit:cover" loading="lazy">
                        </div>
                    @endforeach
                                        
                    <div class="property-rating-overlay">
                        @php
                            $rating = $property->overall_rating;
                            $full_stars = floor($rating);
                            $half_star = $rating - $full_stars;
                        @endphp
                        
                        <div class="rating-badge">
                            @for ($i = 1; $i <= 5; $i++)
                                @if ($i <= $full_stars)
                                    <i class="fa fa-star text-warning"></i>
                                @elseif($half_star > 0)
                                    <i class="fa fa-star-half-alt text-warning"></i>
                                    @php $half_star = 0; @endphp
                                @else
                                    <i class="far fa-star text-warning"></i>
                                @endif
                            @endfor
                        </div>
                    </div>
                </div>
              
                <div class="card-body">
                    <div class="item-card2">
                        <div class="item-card2-text">
                            <a href="{{ url('/property-detail/' . $property->id) }}" class="text-dark">
                                <span style="display: flex; gap: 10px;">
                                    <h4 class="font-weight-bold mb-0">{{ $property->property_name }}</h4>
                                    <p class="mb-0">({{$property->category}})</p>
                                </span>
                            </a>
                            <p class="mb-4 mt-1"><i class="fa fa-map-marker text-danger me-1"></i>
                                @if ($property->location->isNotEmpty())
                                    @foreach ($property->location as $location)
                                        {{ $location->area }},
                                        {{ $location->city }}.
                                    @endforeach
                                @else
                                    No address available
                                @endif
                            </p>
                            <ul class="item-card2-list">
                                @if ($property->category != 'PG')
                                    <li><a href="javascript:void(0);"><i class="fa fa-arrows-alt text-muted me-1"></i>
                                            {{ $property->size }}</a></li>
                                    <li><a href="javascript:void(0);" class="icons"><i
                                                class="fa fa-bed text-muted me-1"></i>{{ $property->bedrooms }} BHK</a></li>
                                    <li>
                                        <a href="javascript:void(0);" class="icons"> <i
                                                class="fa fa-birthday-cake text-muted me-1"></i> 
                                            @php
                                                $ageContent = '';
                                                switch ($property->age) {
                                                    case 1:
                                                        $ageContent = 'Less than a year';
                                                        break;
                                                    case 2:
                                                        $ageContent = '1 to 3 year';
                                                        break;
                                                    case 3:
                                                        $ageContent = '3 to 5 year';
                                                        break;
                                                    case 11:
                                                        $ageContent = '5 to 10 year';
                                                        break;
                                                    default:
                                                        $ageContent = 'More than 10 year';
                                                        break;
                                                }
                                            @endphp
                                            {{ $ageContent }}
                                        </a>
                                    </li>
                                    <li><a href="javascript:void(0);" class="icons"> <i class="fa fa-compass text-muted me-1"></i>
                                            {{ $property->facing }} facing</a></li>
                                @else
                                    <li><a href="javascript:void(0);" class="icons"> <i class="fa fa-venus-mars text-muted me-1"></i>
                                            {{ $property->preferred_gender }}</a></li>
                                    <li>
                                        <a href="javascript:void(0);" class="icons"> <i
                                                class="fa fa-birthday-cake text-muted me-1"></i> 
                                            @php
                                                $ageContent = '';
                                                switch ($property->age) {
                                                    case 1:
                                                        $ageContent = 'Less than a year';
                                                        break;
                                                    case 2:
                                                        $ageContent = '1 to 3 year';
                                                        break;
                                                    case 3:
                                                        $ageContent = '3 to 5 year';
                                                        break;
                                                    case 11:
                                                        $ageContent = '5 to 10 year';
                                                        break;
                                                    default:
                                                        $ageContent = 'More than 10 year';
                                                        break;
                                                }
                                            @endphp
                                            {{ $ageContent }}
                                        </a>
                                    </li>
                                    <li>
                                        <a href="javascript:void(0);" class="icons text-nowrap"> <i class="fas fa-bed text-muted me-1"></i>
                                        {{ implode(', ', explode(',', $property->room_category)) }}</a>
                                    </li>
                                    <li></li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
                                            @endif
                                        @endforeach
                                    </div>

                                     @if ($ratedProperties->count() > 6)
    <div class="row">
        <div class="col-12 text-center">
            <button class="btn rounded-pill btn-primary text-white" id="togglePropertiesBtn" style="background: #ffa012; border: #ffa012">
                Explore All Listings
            </button>
        </div>
    </div>
@endif
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</section>
@endif

<section class="sptb position-relative pattern" style="padding-top: 25px !important; padding-bottom: 25px !important;" data-bs-image-src="{{ asset($banners->first()->image) }}">
    <div class="container">
        <div class="section-title center-block text-center">
            <h1 class="text-white position-relative owner-tenant" style="font-size:1.5rem;margin-bottom:0.5rem;">What Our Tenants & Property Owners Say !</h1>
            <p class="text-white">Real words from real people who trust hovee Rent.</p>
        </div>
        <div class="row justify-content-center">
            <div class="col-md-8 testi-content" data-aos="fade-left">
                <div id="myCarousel" class="owl-carousel testimonial-owl-carousel">
                    @foreach ($testimonials as $testimonial)
                        <div class="item text-center ">
                            <div class="card border-0 p-3">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <img src="{{ $testimonial->owner?->profile_images ? asset($testimonial->owner?->profile_images) : asset('assets/guest_profile.png') }}"
                                             class="rounded-circle shadow" 
                                             alt="Owner Image" 
                                             style="width: 70px; height: 70px; object-fit: cover;" loading="lazy">
                                    </div>
                                    <p class="text-white-90 fs-6 fst-italic mb-3">
                                        <i class="fa fa-quote-left me-1"></i>
                                        {{ $testimonial->testimonial }}
                                    </p>
                                    <h6 class="text-white-90 fs-6 fst-italic mb-2">
                                        - {{ $testimonial->owner?->first_name ?? 'Anonymous' }}
                                    </h6>
                                    <a href="{{ url('/testimonials') }}" class="btn btn-warning btn-sm mt-2 mb-2 px-4">
                                        Read More Experiences
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            
        </div>
    </div>
</section> 

<section class="sptb bg-white">
    <div class="container">
        <div class="section-title center-block text-center">
                <h2 style=" padding: 0.5rem; display: inline-block;">Blogs </h2>
        </div>
        <div id="defaultCarousel" class="owl-carousel Card-owlcarousel owl-carousel-icons">
                @foreach ($blogs as $blog)
                    <div class="item">
                        <div class="card mb-4" style="height: 450px;">
                            <div class="item7-card-img">
                                <a href="{{ url('/blog-details/' . $blog->slug) }}"></a>
                                <img src="{{ $blog->image }}" alt="img" class="cover-image"
                                    style="width: 100%; height: 200px; object-fit: cover;" loading="lazy">
                                <div class="item7-card-text">
									<span class="badge badge-success">New</span>
								</div>
                            </div>
                            <div class="card-body p-4" style="height: 200px;">
                                <div class="item7-card-desc d-flex mb-2">
									<a href="javascript:void(0);" class="text-muted"><i class="fa fa-calendar-o text-muted me-2"></i>{{ $blog->created_at->format('M d, Y') }}</a>
									
								</div>
                                <a href="{{ url('/blog-details/' . $blog->slug) }}" class="text-dark" >
                                    <h4 class="fs-20">{!! \Illuminate\Support\Str::limit(strip_tags($blog->title), 30) !!}</h4>
                                </a>
                                <p style="margin-top: 20px !important;">{!! \Illuminate\Support\Str::limit(strip_tags($blog->content), 140) !!}</p>
                                
                            </div>
                            <div class="card-footer">
                                <a href="{{ url('/blog-details/' . $blog->slug) }}" class="btn btn-primary blog-read-more">Read More</a>
                            </div>
                        </div>
                    </div>
                @endforeach
        </div>
    </div>
</section>

<section class="main-footer">
    <footer class="bg-black text-white" style="background-color: #eeeeee !important;">
        <div class="footer-main">
            <div class="">

                <div class="row" style="display:flex; justify-content:center; padding:20px; margin: auto">

                    
                    <div class="col-lg-3 col-md-6 col-sm-12 company">
                        <h6 class="main-6">Company</h6>
                        <ul class="list-unstyled mb-0">
                            <li><a href="{{ url('/about') }}"><i class="typcn typcn-chevron-right op5 me-1"></i>About
                                    Us</a></li>

                            <li><a href="{{ url('/terms-conditions') }}"><i
                                        class="typcn typcn-chevron-right op5 me-1"></i>Terms and
                                    Conditions</a></li>
                            <li><a href="{{ url('/privacy') }}"><i
                                        class="typcn typcn-chevron-right op5 me-1"></i>Privacy
                                    Policy</a></li>

                            <li><a href="{{ url('/service') }}"><i
                                        class="typcn typcn-chevron-right op5 me-1"></i>Services</a></li>
                            <li><a href="{{ url('/enquiry') }}"><i
                                        class="typcn typcn-chevron-right op5 me-1"></i>Contact Us</a></li>
                          <!-- <li><a href="{{ url('/feedback') }}"><i
                                        class="typcn typcn-chevron-right op5 me-1"></i>Feedback</a></li> -->
                                          <li><a target="blank" href="https://docs.google.com/forms/d/e/1FAIpQLSeGj2wxUP1sKQgj0f4seOwZofge5ruJjoleTuSqpM7zIXxoKA/viewform"><i
                                        class="typcn typcn-chevron-right op5 me-1"></i>Submit a Feedback Form</a></li>
                        </ul>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-12">
                        <h6>Help & Support</h6>
                        <ul class="list-unstyled mb-0">
                            <li><a href="{{ url('/blog-list') }}"><i
                                        class="typcn typcn-chevron-right op5 me-1"></i>Blogs </a></li>
                          
                            <li><a href="{{ url('/faq') }}"><i class="typcn typcn-chevron-right op5 me-1"></i>FAQ</a>
                            </li>
                            <li><a href="{{ url('/how-works') }}"><i class="typcn typcn-chevron-right op5 me-1"></i>How hovee Rent Works?</a></li>
                            <li><a href="{{ url('/help-and-support') }}"><i
                                        class="typcn typcn-chevron-right op5 me-1"></i>Need Assistance?</a></li>

                          
                        </ul>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-12 footer-contacts">
                        <h6>Contact</h6>

                        <ul class="list-unstyled mb-0">

                            <li>
                                <a href="javascript:void(0);"><i class="fa fa-envelope text-primary me-3"></i>
                                    shersigroup@gmail.com</a>
                            </li>
                            <li>
                                <a href="javascript:void(0);"><i class="fa fa-phone text-primary me-3"></i> + 91
                                    80153 29279</a>
                            </li>
                            <li style="display: flex; ">
                                <i style="margin-top: 5px" class="fa fa-home text-primary me-3"></i>
                                <a href="javascript:void(0);">
                                    12, Gopal Street, Vadapalani, Chennai, Tamil Nadu - 600026.</a>
                            </li>
                          
                        </ul>
                        <ul class="list-unstyled list-inline mt-3">
                            <li class="list-inline-item">
                                <a target="blank" href="https://www.facebook.com/hoveeRent" class="btn-floating btn-sm rgba-white-slight waves-effect waves-light mx-1 insta-color-code">
                                    <i class="fa fa-facebook bg-facebook"></i>
                                </a>
                            </li>
                            <li class="list-inline-item">
                                <a target="blank" href="https://www.instagram.com/hoveerent/" class="btn-floating btn-sm rgba-white-slight waves-effect waves-light mx-1 insta-color-code">
                                    <i class="fa fa-instagram bg-instagram"></i>
                                </a>
                            </li>
                            <li class="list-inline-item">
                                <a target="blank" href="https://x.com/hoveeRent" class="btn-floating btn-sm rgba-white-slight waves-effect waves-light mx-1">
                                    <i class="fa fa-twitter bg-info"></i>
                                </a>
                            </li>
                            <li class="list-inline-item">
                                <a target="blank" href="https://www.youtube.com/@hoveeRent" class="btn-floating btn-sm rgba-white-slight waves-effect waves-light mx-1 yt-icon">
                                    <svg class="youtube-icon" style="color: #fff" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-youtube" viewBox="0 0 16 16">
                                        <path d="M8.051 1.999h.089c.822.003 4.987.033 6.11.335a2.01 2.01 0 0 1 1.415 1.42c.101.38.172.883.22 1.402l.01.104.022.26.008.104c.065.914.073 1.77.074 1.957v.075c-.001.194-.01 1.108-.082 2.06l-.008.105-.009.104c-.05.572-.124 1.14-.235 1.558a2.01 2.01 0 0 1-1.415 1.42c-1.16.312-5.569.334-6.18.335h-.142c-.309 0-1.587-.006-2.927-.052l-.17-.006-.087-.004-.171-.007-.171-.007c-1.11-.049-2.167-.128-2.654-.26a2.01 2.01 0 0 1-1.415-1.419c-.111-.417-.185-.986-.235-1.558L.09 9.82l-.008-.104A31 31 0 0 1 0 7.68v-.123c.002-.215.01-.958.064-1.778l.007-.103.003-.052.008-.104.022-.26.01-.104c.048-.519.119-1.023.22-1.402a2.01 2.01 0 0 1 1.415-1.42c.487-.13 1.544-.21 2.654-.26l.17-.007.172-.006.086-.003.171-.007A100 100 0 0 1 7.858 2zM6.4 5.209v4.818l4.157-2.408z" />
                                    </svg>
                                </a>
                            </li>
                            <li class="list-inline-item">
										<a target="blank" href="https://www.linkedin.com/feed/update/urn:li:activity:7328711535021686784" class="btn-floating btn-sm rgba-white-slight waves-effect waves-light mx-1 yt-icon" style="background: #007ab5 !important;">
											<svg class="youtube-icon" style="color: #fff" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-linkedin" viewBox="0 0 16 16">
  											<path d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854zm4.943 12.248V6.169H2.542v7.225zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248S2.4 3.226 2.4 3.934c0 .694.521 1.248 1.327 1.248zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225z"/>
                                        </svg>
										</a>
										
									</li>
                        </ul>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-12">
                        <h6>Experience hovee Rent App</h6>
                        <ul class="list-unstyled mb-0">

                            <li><span><a href="{{ url('/') }}"> <img class="appstore"
                                            src="{{ asset('assets/images/downloadapp.png') }}"
                                            alt="" loading="lazy"></a></span><span><a href="{{ url('/') }}"> &nbsp;
                                        &nbsp;
                                        <img class="appstore" src="{{ asset('assets/images/download.png') }}"
                                            alt="" loading="lazy"></a></span></li>


                        </ul>
                        &nbsp;
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <span><a href="{{ url('/') }}"> <img
                                            src="{{ asset('assets/images/barcode.png') }}" alt="" loading="lazy"></a></span>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <span>
                                    <p class="barcode-sub">Open camera & scan the QR code to Download the App</p>
                                </span>
                            </div>
                        </div>


                    </div>

                </div>
            </div>
        </div>
        
        <div class="bg-primary p-0 text-white">
            <div class="container">
                <div class="row d-flex">
                    <div class="col-lg-12 col-sm-12 mb-2 mt-2 text-center">
                        Copyright © 2025 <a href="https://shersicommunication.com/index-live.php" style="color: #FFA012;" target="_blank">hovee Shersi Communication Private
                            Limited</a>

                    </div>

                </div>
            </div>
        </div>
    </footer>
</section>
<div class="live-chat">
    <div class="trigger">
        <div class="trigger-inside">
            <a href="{{ url('/help-and-support') }}"><span>Need Assistance?</span></a>
        </div>
    </div>
    <div class="start">
        <ul class="nav nav-tabs justify-content-center bg-tranparent mb-3" role="tablist"
            style="height: 65px; color: #fff !important;">
            <li class="nav-item" role="presentation">
                <a class="nav-link active text-white  py-2 fs-6 bg-primary mx-1" id="tab-11-tab" data-bs-toggle="tab"
                    href="#tab-11" role="tab" aria-controls="tab-11" aria-selected="true">Billing
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link text-white   py-2 fs-6 bg-primary" id="tab-12-tab" data-bs-toggle="tab"
                    href="#tab-12" role="tab" aria-controls="tab-12" aria-selected="false">Technical </a>
            </li>
        </ul>


        <div class="tab-content">
            <div class="tab-pane active p-3" id="tab-11">
                <div class="accordion accordion-flush" id="accordionFlushExample">
                    <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="flush-headingOne">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#flush-collapseOne" aria-expanded="false"
                                aria-controls="flush-collapseOne">
                               What payment methods are accepted?
                            </button>
                        </h2>
                        <div id="flush-collapseOne" class="accordion-collapse collapse"
                            aria-labelledby="flush-headingOne" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body text-dark">We accept various payment methods, including credit card, debit cards,and bank transfers.Check the "Payments" section for the full list of accepted methods.</div>
                        </div>
                    </div>
                    <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="flush-headingTwo">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#flush-collapseTwo" aria-expanded="false"
                                aria-controls="flush-collapseTwo">
                               How can I view my payment history?
                            </button>
                        </h2>
                        <div id="flush-collapseTwo" class="accordion-collapse collapse"
                            aria-labelledby="flush-headingTwo" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body text-dark">You can view your payment history by logging into your account and navigating to the "Payment History" section. Here, you'll see a list of all your past payments,including dates and amounts.</div>
                        </div>
                    </div>
                    <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="flush-headingThree">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#flush-collapseThree" aria-expanded="false"
                                aria-controls="flush-collapseThree">
                                How can I use the premium filter feature?
                            </button>
                        </h2>
                        <div id="flush-collapseThree" class="accordion-collapse collapse"
                            aria-labelledby="flush-headingThree" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body text-dark">The premium filter feature is exclusively available for our paid customers. Subscribe to one of our plans to receive additional benefits.</div>
                        </div>
                    </div>
                    <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="flush-headingFour">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#flush-collapseFour" aria-expanded="false"
                                aria-controls="flush-collapseFour">
                               How do I set up my payment method?
                            </button>
                        </h2>
                        <div id="flush-collapseFour" class="accordion-collapse collapse"
                            aria-labelledby="flush-headingFour" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body text-dark">To set up your payment method, log in to your account and go to the "Payment" section.Here, you can add your preferred payment method,such as a credit/debit card or bank account.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane p-3" id="tab-12">
                <div class="accordion accordion-flush" id="accordionFlushExample">
                    <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="flush-headingfour">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#flush-collapsefour" aria-expanded="false"
                                aria-controls="flush-collapsefour">
                               How do I create an account?
                            </button>
                        </h2>
                        <div id="flush-collapsefour" class="accordion-collapse collapse"
                            aria-labelledby="flush-headingfour" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body text-dark">To create an account,click on the "Sign Up" button on the homepage. Fill in the
required details, including your name,email address,and password.Once completed,
you'll recevie a confirmation email.Click on the link in the email to verify your account.</div>
                        </div>
                    </div>
                    <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="flush-headingfive">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#flush-collapsefive" aria-expanded="false"
                                aria-controls="flush-collapsefive">
                               Where can I view my properties?
                            </button>
                        </h2>
                        <div id="flush-collapsefive" class="accordion-collapse collapse"
                            aria-labelledby="flush-headingfive" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body text-dark">View your Property in the "My Property List".</div>
                        </div>
                    </div>
                    <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="flush-headingsix">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#flush-collapsesix" aria-expanded="false"
                                aria-controls="flush-collapsesix">
                                How do I update my account details?
                            </button>
                        </h2>
                        <div id="flush-collapsesix" class="accordion-collapse collapse"
                            aria-labelledby="flush-headingsix" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body text-dark">To update your account and navigate to the "My Profile Setting" section. Here,you
can update your personal information, email address and password by uploading
the ID proof.</div>
                        </div>
                    </div>
                     <div class="accordion-item mb-2">
                        <h2 class="accordion-header" id="flush-headingseven">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#flush-collapseseven" aria-expanded="false"
                                aria-controls="flush-collapseseven">
                                How to add a property?
                            </button>
                        </h2>
                        <div id="flush-collapseseven" class="accordion-collapse collapse"
                            aria-labelledby="flush-headingseven" data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body text-dark">User can add property by post property in home page and Add property in menu page.</div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ url('/chat') }}" class="btn btn-secondary text-white">Start Chat</a>
        </div>
    </div>

</div>
<a href="#top" id="back-to-top"><i class="fa fa-rocket"></i></a>


    
<script src="https://maps.googleapis.com/maps/api/js?key={{env('GOOGLE_MAP_KEY')}}&libraries=places,geocoder&callback=initMap" async defer></script>
<script src="{{ asset('assets/js/index.js') }}"></script>
<script src="{{ asset('assets/js/main.js') }}"></script>


<script defer>
$(document).ready(() => {
  let autocompleteService = new google.maps.places.AutocompleteService();
  let maxLimit = 3;
    localStorage.removeItem('select2-cache-multi-location');

  function initAutocomplete() {
    const $select = $("#multi-location");

    $select.select2({
      placeholder: "Search destinations",
      allowClear: false,
      tags: true,
      multiple: true,
      ajax: {
        transport: function (params, success, failure) {
          let query = params.data.term;
          if (!query || query.length < 3) return;

          autocompleteService.getPlacePredictions(
            { input: query },
            function (predictions, status) {
              if (
                status !== google.maps.places.PlacesServiceStatus.OK ||
                !predictions
              ) {
                return;
              }

              let results = predictions.map((prediction) => ({
                id: prediction.description,
                text: prediction.description,
              }));

              success({ results });
            }
          );
        },
        processResults: function (data) {
          return {
            results: data.results,
          };
        },
      },
    });

function toggleSearchInput() {
  const selectedCount = $select.select2('data').length;
  const searchInput = $('.select2-search__field');

  if (selectedCount >= maxLimit) {
    // keep input visible but disabled
    searchInput.prop('disabled', true);
    searchInput.attr('placeholder', ''); 
    searchInput.css({
      'width': '1px',   // ensures minimal width
      'min-width': '100px', // prevent collapsing completely
      'opacity': '0.5', // give disabled effect
      'cursor': 'not-allowed'
    });
  } else {
    searchInput.prop('disabled', false);
    searchInput.css({
      'min-width': '100px',
      'opacity': '1',
      'cursor': 'text'
    });

    if (selectedCount === 0) {
      searchInput.attr('placeholder', 'Search destinations');
    } else {
      searchInput.attr('placeholder', '');
    }
  }
}


    $select.on('select2:select select2:unselect', function () {
      setTimeout(toggleSearchInput, 0);
    });

    $select.on('select2:open', function () {
      toggleSearchInput();
    });
  }

  initAutocomplete();
});



        $(document).ready(() => {
        function sleep(ms) {
            return new Promise(resolve => setTimeout(resolve, ms));
        }
        const wishlist = {
            list: new Set(),
            __init: function() {
                this.getwishlist()
                $('.wishlist').click(async function(e) {

                    try {
                        e.preventDefault();
                        const url = '{{ route('wishlist.add') }}';
                        const property_id = $(this).data('id')
                        const form = new FormData();
                        form.set('property_id', property_id)
                        form.set('_token', '{{ csrf_token() }}')


                        const response = await fetch(url, {
                            method: 'POST',
                            redirect: 'follow',
                            body: form,
                        });




                        if (response.redirected) {
                            ui.alert('Unable to perform action')
                            ui.danger('please try to login');
                            await sleep(1000);
                            window.location.replace(response.url);
                            return Promise.resolve();
                        }
                        const result = await response.json()


                        if (result.status == 'bad') {
                            throw new error(result.msg)
                        }

                        if (result.state) {
                            $(`.wishlist[data-id='${property_id}']`).addClass('heart-fill');
                             ui.alert("Property added to favorites")
                        } else {
                            $(`.wishlist[data-id='${property_id}']`).removeClass('heart-fill');
                            ui.alert("Property removed from favorites")
                        }
                        window.bellify.favourites()

                        console.log(result)
                    } catch (error) {
                        console.error(error)
                    }

                })


            },

            getwishlist: async function() {
                try {


                    const url = '{{ route('wishlist.get') }}';
                    const form = new FormData();
                    const response = await fetch(url, {
                        method: 'GET',

                    });
                    const result = await response.json()


                    if (result.status == 'bad') {
                        throw new error(result.msg)
                    }

                    this.list = new Set(result.data)

                    result.data.forEach(element => {
                        $(`.wishlist[data-id='${element}']`).addClass('heart-fill');
                    });
                } catch (error) {
                    console.error(error)
                }
            }

        }
        wishlist.__init();


    });
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const container = document.querySelector('.guest-search-bar a');
        if (container) {
            const parent = container.parentNode;
            while (container.firstChild) {
                parent.insertBefore(container.firstChild, container);
            }
            parent.removeChild(container);
        }
    });
</script>
<script>
    $(document).ready(function() {
        const notification = {
            counter: 0,
            fav: 0,
            set count(v) {
                this.counter = v;
                $('#notification-counter').attr('data-count', v)

            },
            set favourite(v) {
                this.fav = v;
                $('#favourite-counter').attr('data-count', v)
            },
            __init: function() {
                this.notification();
                this.favourites();
            },
            notification: async function() {
                try {
                    const url = "{{ url(env('MAIN_URL') . 'get-notification-count') }}"
                    const response = await fetch(url);
                    const result = await response.json();
                    if (result.status == 'success') {
                        this.count = result.count
                    }

                } catch (error) {
                    this.count = 0
                    throw error
                }
            },
            favourites: async function() {
                try {
                    const url = "{{ url(env('MAIN_URL') . 'get-favourite-count') }}"
                    const response = await fetch(url);
                    const result = await response.json();
                    if (result.status == 'success') {
                        this.favourite = result.count
                    }

                } catch (error) {
                    this.favourite = 0
                    throw error
                }
            }
        }
        notification.__init();

        window.bellify = notification


        const intro = {
            __init: function() {
                $('#intro-close-btn').click(() => {
                    $('#intro-container').hide();
                    localStorage.setItem("intro", true);
                })

                if (localStorage.getItem("intro")) {
                    $('#intro-container').hide();
                }
            }
        }
        intro.__init();
    })
</script>

<script>
	function toggleChat() {
    const chatbox = document.getElementById('chatbox');
    const toggleButton = document.querySelector('.chatbox-toggle');
    const toggleText = document.querySelector('.chatbox-toggle-text');
    const isOpen = chatbox.classList.toggle('active');
    toggleButton.style.display = isOpen ? 'none' : 'flex';
    toggleText.style.display = isOpen ? 'none' : 'flex';
}
</script>
<style>
    .chatbox-toggle {
    position: fixed;
    bottom: 100px;
    background-color: #112e89;
}
</style>


	   <button class="chatbox-toggle" onclick="toggleChat()">
        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" class="bi bi-chat-dots" viewBox="0 0 16 16">
  <path d="M5 8a1 1 0 1 1-2 0 1 1 0 0 1 2 0m4 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0m3 1a1 1 0 1 0 0-2 1 1 0 0 0 0 2"></path>
  <path d="m2.165 15.803.02-.004c1.83-.363 2.948-.842 3.468-1.105A9 9 0 0 0 8 15c4.418 0 8-3.134 8-7s-3.582-7-8-7-8 3.134-8 7c0 1.76.743 3.37 1.97 4.6a10.4 10.4 0 0 1-.524 2.318l-.003.011a11 11 0 0 1-.244.637c-.079.186.074.394.273.362a22 22 0 0 0 .693-.125m.8-3.108a1 1 0 0 0-.287-.801C1.618 10.83 1 9.468 1 8c0-3.192 3.004-6 7-6s7 2.808 7 6-3.004 6-7 6a8 8 0 0 1-2.088-.272 1 1 0 0 0-.711.074c-.387.196-1.24.57-2.634.893a11 11 0 0 0 .398-2"></path>
</svg>
    </button>

    <!-- Chat Popup -->
    <section class="chatbox-popup" id="chatbox">
        <header class="chatbox-popup__header">
            <aside style="flex:3">
                <!-- <i class="fas fa-robot fa-3x chatbox-popup__avatar"></i> -->
				 <img width="60px" src="{{ asset('assets/customer.png')}}" alt="">
            </aside>
            <aside style="flex:8">
                <h1 class="chat-user-name">hovee Support</h1>
                <span></span>
            </aside>
            <aside style="flex:3; text-align:right;">
                <button class="chatbox-panel-close" onclick="toggleChat()"><i class="fas fa-times"></i></button>
            </aside>
        </header>

        <main class="chatbox-popup__main" id="chat-area">
            <div class="message message-left">
                <div class="message-content">
                    Hello! I'm your virtual assistant. How can I help you today?
                    <div class="timestamp">Just now</div>
                </div>
            </div>
        </main>

<footer class="chatbox-popup__footer" style="padding: 1rem; background-color: #f9f9f9; border-top: 1px solid #e2e8f0;">
    <div class="quick-replies" style="display: flex; flex-wrap: wrap; gap: 0.5rem; justify-content: space-between; align-items: center;">
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <button onclick="sendUserMessage('General & Account Related')" style="padding: 0.5rem 1rem;  border: 1px solid #f59e0b; background-color: #112e89; color: white; border-radius: 0.375rem; cursor: pointer;">
                General
            </button>
            <button onclick="sendUserMessage('Tenant Related')" style="padding: 0.5rem 1rem; border: 1px solid #f59e0b; background-color: #112e89; color: white; border-radius: 0.375rem; cursor: pointer;">
                Tenant
            </button>
            <button onclick="sendUserMessage('Owner Related')" style="padding: 0.5rem 1rem;border: 1px solid #f59e0b; border: none; background-color: #112e89; color: white; border-radius: 0.375rem; cursor: pointer;">
                Owner
            </button>
        </div>
        <div>
            <a href="{{ url('chat') }}" style="padding: 0.5rem 1rem; background-color: #112e89;border: 1px solid #f59e0b; color: white; text-decoration: none; border-radius: 0.375rem; display: inline-block;">
                💬 Live Chat
            </a>
        </div>
    </div>
</footer>

    </section>

    <script>
        $(document).ready(function() {
            const toggleButton = $(".chatbox-toggle");
            const chatPopup = $(".chatbox-popup");
            let isOpen = false;

            // Show popup with animation
            setTimeout(() => {
                chatPopup.addClass('visible');
            }, 1000);

            toggleButton.click(function() {
                isOpen = !isOpen;
                if (isOpen) {
                    chatPopup.fadeIn().addClass('visible');
                    toggleButton.hide();
                } else {
                    chatPopup.fadeOut().removeClass('visible');
                    toggleButton.show();
                }
            });

            $(".chatbox-panel-close").click(function() {
                chatPopup.fadeOut().removeClass('visible');
                toggleButton.show();
                isOpen = false;
            });

            $("#user-message").on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    sendMessageFromInput();
                }
            });
        });

        function sendMessageFromInput() {
            const message = $("#user-message").val().trim();
            if (message) {
                sendUserMessage(message);
                $("#user-message").val('').focus();
            }
        }

        function formatTimestamp() {
            const now = new Date();
            return now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        const sessionId = 'session_' + Math.random().toString(36).substr(2, 9);
        const DIALOGFLOW_ENDPOINT = '{{env("MAIN_URL")}}dialogflow'; // Update with your endpoint

function sendUserMessage(text) {
    if (!text.trim()) return;

    const chatArea = document.getElementById('chat-area');
    const timestamp = formatTimestamp();

    // Append user message
    const userMsg = document.createElement('div');
    userMsg.className = 'message message-right';
    userMsg.innerHTML = `
        <div class="message-content">
            ${text}
            <div class="timestamp">${timestamp}</div>
        </div>
    `;
    chatArea.appendChild(userMsg);
    chatArea.scrollTop = chatArea.scrollHeight;

    // Typing indicator
    const typingIndicator = document.createElement('div');
    typingIndicator.className = 'message message-left typing-indicator';
    typingIndicator.innerHTML = `
        <div class="message-content">
            <i class="fas fa-circle"></i>
            <i class="fas fa-circle"></i>
            <i class="fas fa-circle"></i>
        </div>
    `;
    chatArea.appendChild(typingIndicator);
    chatArea.scrollTop = chatArea.scrollHeight;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!csrfToken) {
        console.error('CSRF token not found');
        showErrorMessage('Error: CSRF token missing.');
        chatArea.removeChild(typingIndicator);
        return;
    }

    console.log('Sending to:', DIALOGFLOW_ENDPOINT, 'Message:', text, 'Session:', sessionId);

    fetch(DIALOGFLOW_ENDPOINT, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            message: text,
            sessionId: sessionId
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Dialogflow Response:', data);
        chatArea.removeChild(typingIndicator);

        // Append bot response (fulfillmentText)
        const botMsg = document.createElement('div');
        botMsg.className = 'message message-left';
        botMsg.innerHTML = `
            <div class="message-content">
                <div>${data.response || 'Sorry, no response from the assistant.'}</div>
                <div class="timestamp">${formatTimestamp()}</div>
            </div>
        `;
        chatArea.appendChild(botMsg);
        chatArea.scrollTop = chatArea.scrollHeight;

        // Append each non-null parameter as a clickable question
        if (data.parameters && Object.keys(data.parameters).filter(k => data.parameters[k] !== null).length > 0) {
            Object.entries(data.parameters)
                .filter(([_, value]) => value !== null)
                .forEach(([key, value]) => {
                    const questionMsg = document.createElement('div');
                    questionMsg.className = 'message message-left question-message';
                    questionMsg.style.cursor = 'pointer'; // Indicate clickable
                    questionMsg.innerHTML = `
                        <div class="message-content">
                            <div>${value}</div>
                            <div class="timestamp">${formatTimestamp()}</div>
                        </div>
                    `;
                    // Add click event to send the question text
                    questionMsg.addEventListener('click', () => {
                        sendUserMessage(value);
                    });
                    chatArea.appendChild(questionMsg);
                    chatArea.scrollTop = chatArea.scrollHeight;
                });
        } else {
            console.warn('No non-null parameters received:', data.parameters);
        }
    })
    .catch(error => {
        console.error('Fetch Error:', error);
        chatArea.removeChild(typingIndicator);
        showErrorMessage('Sorry, I\'m having trouble connecting. Please try again later.');
    });
}

function showErrorMessage(message) {
    const chatArea = document.getElementById('chat-area');
    const errorMsg = document.createElement('div');
    errorMsg.className = 'message message-left';
    errorMsg.innerHTML = `
        <div class="message-content">
            ${message}
            <div class="timestamp">${formatTimestamp()}</div>
        </div>
    `;
chatArea.appendChild(questionMsg);
chatArea.scrollTo({
    top: chatArea.scrollHeight,
    behavior: 'smooth'
});
}
    </script>
    <script src="{{ asset('assets/plugins/horizontal-menu/horizontal.js') }}"></script>

</body>
</html>
