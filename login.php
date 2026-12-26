<?php // Loads database connection and handles user sign-in
require_once 'db.php'; // Connects to MySQL and loads helper functions
redirectIfLoggedIn($pdo); // Sends already signed-in users to Dashboard

$username = ''; // Keeps typed username if login fails
$error = ''; // Holds error message shown under the form

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Runs when the user submits the sign-in form
  $username = strtolower(trim($_POST['username'] ?? '')); // Cleans username for case-insensitive login
  $password = $_POST['password'] ?? ''; // Reads submitted password

  if ($username === '' || $password === '') { // Checks both fields are filled
    $error = 'Invalid username or password.'; // Shows generic login error
  } else { // Queries MySQL for the user account
    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1'); // Prepares user lookup
    $stmt->execute([$username]); // Searches by lowercase username
    $user = $stmt->fetch(); // Fetches account row if found

    if ($user && password_verify($password, $user['password_hash'])) { // Verifies hashed password safely
      session_regenerate_id(true); // Refreshes session ID to prevent session hijacking
      $_SESSION['user_id'] = (int) $user['id']; // Stores user ID in session
      $_SESSION['username'] = $user['username']; // Stores username in session
      header('Location: index.php'); // Redirects to the Dashboard
      exit; // Stops script after redirect
    } else { // Wrong username or password
      $error = 'Invalid username or password.'; // Shows generic error for security
    } // Ends password verify check
  } // Ends empty fields check
} // Ends POST handler

$pageTitle = 'Sign In'; // Browser tab title for this page
$showNav = false; // Hides the navbar on the login page
require 'header.php'; // Outputs HTML head and opening body tag
/* Ends Sign In PHP logic */ ?>

  <main class="auth-wrap"> <!-- Centers the sign-in card on the screen -->
    <section class="auth-card" aria-label="Sign in"> <!-- Card containing the login form -->
      <h1 class="auth-brand"> <!-- Main page heading showing logo and brand name -->
        <img src="logo.svg" alt="Spend Smart logo" class="brand-logo" width="22" height="22"> <!-- App logo image with descriptive alt text -->
        <span>Spend Smart</span> <!-- Displays the app brand name -->
      </h1> <!-- Ends the brand heading -->
      <p class="auth-sub">Sign in with your username to access your budget.</p> <!-- Short helper line below the brand -->

      <form id="loginForm" method="post" action="login.php"> <!-- Sign-in form using username and password -->
        <label for="username">Username</label> <!-- Label connected to the username input -->
        <input id="username" name="username" type="text" value="<?php echo e($username); ?>" placeholder="Enter your username" autocomplete="username" required> <!-- Text field for the account username -->

        <label for="password">Password</label> <!-- Label connected to the password input -->
        <input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required> <!-- Hidden text field for the account password -->

        <button type="submit" id="submitBtn">Sign in</button> <!-- Submit button to start sign-in -->
        <div class="msg<?php echo $error !== '' ? ' err' : ''; ?>" id="msg" role="alert"><?php echo e($error); ?></div> <!-- Box displaying login error messages -->
      </form> <!-- Ends the sign-in form -->

      <p class="auth-switch"> <!-- Helper prompt for new visitors -->
        Don't have an account? <a href="signup.php">Sign up</a> <!-- Link to the registration page -->
      </p> <!-- Ends the switch prompt -->
    </section> <!-- Ends the sign-in card -->
  </main> <!-- Ends the centered main area -->

<?php require 'footer.php'; /* Loads shared footer, script, and closing tags */ ?>
